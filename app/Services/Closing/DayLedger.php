<?php

namespace App\Services\Closing;

use App\Enums\StockMovementType;
use App\Models\Invoice;
use App\Models\InvoiceTransaction;
use App\Models\ProductSale;
use App\Models\ProductSaleItem;
use App\Models\StockMovement;
use App\Models\Subscription;
use App\Models\User;
use App\Support\AppConfig;
use App\Support\Billing\PaymentMethod;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

/**
 * Everything that moved money, or gave something away, between two days.
 * Read straight from the records, so nothing here can be typed over.
 *
 * @phpstan-type Entry array{at: CarbonImmutable, kind: string, details: string, client: string, amount: float, method: string, invoice: string, note: string, user: string, counts: bool}
 */
class DayLedger
{
    /**
     * Totals by way of payment: refunds subtracted, cancelled sales left out.
     *
     * @return array{cash: float, card: float, other: float}
     */
    public function totals(string $date): array
    {
        $totals = ['cash' => 0.0, 'card' => 0.0, 'other' => 0.0];

        foreach ($this->entries($date, $date)->where('counts', true) as $entry) {
            $totals[in_array($entry['method'], ['cash', 'card'], true) ? $entry['method'] : 'other'] += $entry['amount'];
        }

        return array_map(fn (float $total): float => round($total, 2), $totals);
    }

    /**
     * The stock history of the period: intake, sales, corrections and what left unpaid.
     *
     * @return EloquentCollection<int, StockMovement>
     */
    public function stockMovements(string $from, string $to): EloquentCollection
    {
        return StockMovement::query()
            ->with(['product', 'author'])
            ->whereBetween('created_at', $this->range($from, $to))
            ->orderBy('id')
            ->get();
    }

    /**
     * Products and subscriptions that left without money that day, such as "2 × Apă (Cadou)".
     *
     * @return list<string>
     */
    public function givenAway(string $date): array
    {
        $subscriptions = collect($this->gifts($this->range($date, $date)))
            ->map(fn (array $gift): string => "{$gift['client']}: {$gift['details']} (".__('app.closing.kinds.gift').')');

        return $this->stockMovements($date, $date)
            ->whereIn('type', StockMovementType::unpaid())
            ->groupBy(fn (StockMovement $movement): string => "{$movement->product_id}|{$movement->type->value}")
            ->map(fn (EloquentCollection $movements): string => abs((int) $movements->sum('quantity'))
                ." × {$movements->first()?->product?->name} ({$movements->first()?->type->getLabel()})")
            ->values()
            ->toBase()
            ->concat($subscriptions)
            ->values()
            ->all();
    }

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    private function range(string $from, string $to): array
    {
        $timezone = AppConfig::timezone();

        return [
            CarbonImmutable::parse($from, $timezone)->startOfDay(),
            CarbonImmutable::parse($to, $timezone)->endOfDay(),
        ];
    }

    /**
     * @return Collection<int, Entry>
     */
    public function entries(string $from, string $to): Collection
    {
        $range = $this->range($from, $to);

        return collect([...$this->payments($range), ...$this->productSales($range), ...$this->uninvoiced($range), ...$this->gifts($range), ...$this->cancelledInvoices($range)])
            ->sortBy(fn (array $entry): int => $entry['at']->getTimestamp())
            ->values();
    }

    /**
     * Money taken or given back for subscriptions. It stays listed even when the
     * invoice was later cancelled or deleted, because the money did move.
     *
     * @param  array{0: CarbonImmutable, 1: CarbonImmutable}  $range
     * @return array<int, Entry>
     */
    private function payments(array $range): array
    {
        return InvoiceTransaction::query()
            ->whereBetween('occurred_at', $range)
            ->get()
            ->map(/** @return Entry */ function (InvoiceTransaction $transaction): array {
                $invoice = Invoice::withTrashed()->find($transaction->invoice_id);
                $subscription = $invoice === null ? null : Subscription::withTrashed()->find($invoice->subscription_id);
                $refund = $transaction->type === 'refund';

                return [
                    'at' => CarbonImmutable::parse($transaction->occurred_at),
                    'kind' => $refund ? 'refund' : 'subscription',
                    'details' => (string) $subscription?->plan()->withTrashed()->value('name'),
                    'client' => (string) $subscription?->member()->withTrashed()->value('name'),
                    'amount' => ($refund ? -1 : 1) * (float) $transaction->amount,
                    'method' => PaymentMethod::normalize($transaction->payment_method),
                    'invoice' => $invoice?->isIssued() ? (string) $invoice->number : '',
                    'note' => match (true) {
                        $invoice === null || $invoice->trashed() => (string) __('app.closing.invoice_deleted'),
                        $invoice->status->value === 'cancelled' => (string) __('app.closing.invoice_cancelled').($invoice->cancel_reason ? ": {$invoice->cancel_reason}" : ''),
                        default => '',
                    },
                    'user' => (string) User::withTrashed()->whereKey($transaction->created_by)->value('name'),
                    'counts' => true,
                ];
            })
            ->all();
    }

    /**
     * @param  array{0: CarbonImmutable, 1: CarbonImmutable}  $range
     * @return array<int, Entry>
     */
    private function productSales(array $range): array
    {
        return ProductSale::query()
            ->with(['items', 'seller'])
            ->whereBetween('created_at', $range)
            ->get()
            ->map(/** @return Entry */ fn (ProductSale $sale): array => [
                'at' => CarbonImmutable::parse($sale->created_at),
                'kind' => $sale->cancelled_at === null ? 'product' : 'cancelled_sale',
                'details' => $sale->items->map(fn (ProductSaleItem $item): string => "{$item->quantity} × {$item->name}")->implode(', '),
                'client' => '',
                'amount' => (float) $sale->total,
                'method' => $sale->payment_method,
                'invoice' => '',
                'note' => $sale->cancelled_at === null
                    ? (string) __('app.closing.receipt_only')
                    : (string) __('app.closing.cancelled_at', ['date' => $sale->cancelled_at->setTimezone(AppConfig::timezone())->format('d.m.Y H:i')]),
                'user' => (string) $sale->seller?->name,
                'counts' => $sale->cancelled_at === null,
            ])
            ->all();
    }

    /**
     * Subscriptions entered without any invoice.
     *
     * @param  array{0: CarbonImmutable, 1: CarbonImmutable}  $range
     * @return array<int, Entry>
     */
    private function uninvoiced(array $range): array
    {
        return Subscription::query()
            ->withoutInvoices()
            ->with(['member', 'plan'])
            ->whereBetween('created_at', $range)
            ->get()
            ->map(/** @return Entry */ fn (Subscription $subscription): array => [
                'at' => CarbonImmutable::parse($subscription->created_at),
                'kind' => 'uninvoiced',
                'details' => (string) $subscription->plan?->name,
                'client' => (string) $subscription->member?->name,
                'amount' => (float) $subscription->plan?->amount,
                'method' => '',
                'invoice' => '',
                'note' => (string) __('app.closing.uninvoiced_note'),
                'user' => '',
                'counts' => false,
            ])
            ->all();
    }

    /**
     * Free subscriptions: listed with their normal value, never counted. A deleted one stays listed.
     *
     * @param  array{0: CarbonImmutable, 1: CarbonImmutable}  $range
     * @return array<int, Entry>
     */
    private function gifts(array $range): array
    {
        return Subscription::withTrashed()
            ->where('is_free', true)
            ->whereBetween('free_granted_at', $range)
            ->get()
            ->map(/** @return Entry */ fn (Subscription $subscription): array => [
                'at' => CarbonImmutable::parse($subscription->free_granted_at),
                'kind' => 'gift',
                'details' => (string) $subscription->plan()->withTrashed()->value('name'),
                'client' => (string) $subscription->member()->withTrashed()->value('name'),
                'amount' => (float) $subscription->free_value,
                'method' => '',
                'invoice' => '',
                'note' => $subscription->free_reason
                    .($subscription->trashed() ? ' ('.__('app.closing.subscription_deleted').')' : ''),
                'user' => (string) User::withTrashed()->whereKey($subscription->free_granted_by)->value('name'),
                'counts' => false,
            ])
            ->all();
    }

    /**
     * Invoices cancelled in the period, with the reason and who did it.
     *
     * @param  array{0: CarbonImmutable, 1: CarbonImmutable}  $range
     * @return array<int, Entry>
     */
    private function cancelledInvoices(array $range): array
    {
        return Invoice::withTrashed()
            ->with('canceller')
            ->whereBetween('cancelled_at', $range)
            ->get()
            ->map(/** @return Entry */ function (Invoice $invoice): array {
                $subscription = Subscription::withTrashed()->find($invoice->subscription_id);

                return [
                    'at' => CarbonImmutable::parse($invoice->cancelled_at),
                    'kind' => 'cancelled_invoice',
                    'details' => (string) $subscription?->plan()->withTrashed()->value('name'),
                    'client' => (string) $subscription?->member()->withTrashed()->value('name'),
                    'amount' => (float) $invoice->total_amount,
                    'method' => '',
                    'invoice' => $invoice->isIssued() ? (string) $invoice->number : '',
                    'note' => (string) $invoice->cancel_reason,
                    'user' => (string) $invoice->canceller?->name,
                    'counts' => false,
                ];
            })
            ->all();
    }
}
