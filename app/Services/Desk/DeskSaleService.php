<?php

namespace App\Services\Desk;

use App\Models\Invoice;
use App\Models\InvoiceTransaction;
use App\Models\Member;
use App\Models\Subscription;
use App\Services\Subscriptions\SubscriptionRenewalService;
use App\Support\AppConfig;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Selling and collecting at the front desk.
 */
class DeskSaleService
{
    public function __construct(private SubscriptionRenewalService $renewals) {}

    /**
     * Sell a plan to an existing member. A previous subscription is renewed, so it
     * leaves the expired list; a first one is created from scratch.
     *
     * @param  array{plan_id: int, start_date: string, payment_method: string, paid_amount: float}  $data
     */
    public function sell(Member $member, array $data): Invoice
    {
        return DB::transaction(function () use ($member, $data): Invoice {
            $previous = $this->latestSubscription($member);

            if ($previous !== null) {
                /** @var Invoice $invoice The desk only ever sells paid subscriptions. */
                $invoice = $this->renewals->renew($previous, [
                    'plan_id' => $data['plan_id'],
                    'start_date' => $data['start_date'],
                    'invoice' => [
                        'date' => $this->today(),
                        'payment_method' => $data['payment_method'],
                        'paid_amount' => $data['paid_amount'],
                    ],
                ])['invoice'];

                return $invoice;
            }

            return $this->renewals->sellFirst($member, $data['plan_id'], $data['start_date'], [
                'date' => $this->today(),
                'payment_method' => $data['payment_method'],
                'paid_amount' => $data['paid_amount'],
            ]);
        });
    }

    /**
     * Invoices that still have money to collect.
     *
     * @return Builder<Invoice>
     */
    public function openInvoices(): Builder
    {
        return Invoice::query()
            ->whereIn('status', ['issued', 'partial', 'overdue'])
            ->where('due_amount', '>', 0)
            ->whereHas('subscription', fn (Builder $query): Builder => $query
                ->where('status', '!=', 'cancelled')
                ->whereHas('member'));
    }

    /**
     * Record money taken for an open invoice, never more than what is still owed.
     * Returns null when there was nothing left to collect.
     */
    public function collect(int $invoiceId, float $amount, string $paymentMethod): ?InvoiceTransaction
    {
        return DB::transaction(function () use ($invoiceId, $amount, $paymentMethod): ?InvoiceTransaction {
            $invoice = $this->openInvoices()->lockForUpdate()->find($invoiceId);
            $amount = min(round($amount, 2), (float) ($invoice->due_amount ?? 0));

            if ($invoice === null || $amount <= 0) {
                return null;
            }

            return $invoice->transactions()->create([
                'type' => 'payment',
                'amount' => $amount,
                'occurred_at' => now()->timezone(AppConfig::timezone()),
                'payment_method' => $paymentMethod,
                'created_by' => auth()->id(),
            ]);
        });
    }

    /**
     * The day after the current subscription ends, or today when nothing is running.
     */
    public function nextStartDate(Member $member): string
    {
        $end = $this->latestSubscription($member)?->end_date->copy()->addDay()->toDateString();

        return max($this->today(), $end ?? $this->today());
    }

    private function latestSubscription(Member $member): ?Subscription
    {
        return $member->subscriptions()
            ->whereNotIn('status', ['cancelled', 'pending_payment'])
            ->orderByDesc('end_date')
            ->orderByDesc('id')
            ->first();
    }

    private function today(): string
    {
        return Carbon::today(AppConfig::timezone())->toDateString();
    }
}
