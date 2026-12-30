<?php

namespace App\Services\Invoices;

use App\Contracts\SettingsRepository;
use App\Enums\Status;
use App\Jobs\SendInvoiceIssuedEmail;
use App\Models\Invoice;
use App\Support\AppConfig;
use App\Support\Billing\PaymentMethod;
use App\Support\Data;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Every sale is kept as a record, but only one paid in full online becomes an invoice.
 * Cash and card at the desk get a receipt from the till instead.
 */
class InvoiceIssuer
{
    public function __construct(private SettingsRepository $settings) {}

    public function issueIfPaidOnline(Invoice $invoice): void
    {
        if ($invoice->isIssued() || $invoice->status !== Status::Paid || ! $this->paidOnlineOnly($invoice)) {
            return;
        }

        DB::transaction(function () use ($invoice): void {
            $today = CarbonImmutable::today(AppConfig::timezone())->toDateString();

            $issued = Invoice::query()
                ->whereKey($invoice->getKey())
                ->whereNull('issued_at')
                ->update([
                    'number' => $this->nextNumber(),
                    'date' => $today,
                    'due_date' => $today,
                    'issued_at' => now(),
                ]);

            if ($issued === 1) {
                $invoice->refresh();
                $this->email($invoice);
            }
        });
    }

    private function paidOnlineOnly(Invoice $invoice): bool
    {
        $methods = $invoice->transactions()->where('type', 'payment')->pluck('payment_method');

        return $methods->isNotEmpty()
            && $methods->every(fn (?string $method): bool => PaymentMethod::isOnline($method));
    }

    /**
     * Invoices have their own series, so that records without an invoice leave no gaps in it.
     */
    private function nextNumber(): string
    {
        $series = trim(Data::string(data_get($this->settings->get(), 'invoice.series')), '- ') ?: 'WEB';

        $last = Invoice::withTrashed()
            ->whereNotNull('issued_at')
            ->where('number', 'like', "{$series}-%")
            ->lockForUpdate()
            ->pluck('number')
            ->map(fn (string $number): int => (int) substr($number, strlen($series) + 1))
            ->max() ?? 0;

        return $series.'-'.($last + 1);
    }

    private function email(Invoice $invoice): void
    {
        $settings = $this->settings->get();

        if (
            ! (bool) data_get($settings, 'notifications.email.enabled', false) ||
            ! (bool) data_get($settings, 'notifications.email.auto_send_invoice_issued', false)
        ) {
            return;
        }

        $email = (string) $invoice->subscription?->member?->email;

        if (filled($email)) {
            SendInvoiceIssuedEmail::dispatch(invoiceId: Data::int($invoice->getKey()), toEmail: $email)->afterCommit();
        }
    }
}
