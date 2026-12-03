<?php

use App\Enums\Status;
use App\Models\Invoice;
use App\Support\AppConfig;
use Illuminate\Support\Carbon;

/**
 * Invoice::created() runs syncFromTransactions(), which recomputes status/due_amount
 * from real transactions — so an invoice can't be created directly with an arbitrary
 * "final" status, and creating one with a due_date already in the past would flip it
 * to overdue at creation time, before the command under test ever runs. Instead, every
 * scenario here is built the way it happens in production: create the invoice with a
 * future due date, let it settle into its real status, then push the due date into the
 * past with a bare query-builder update (bypassing model events) — exactly how a due
 * date naturally lapses over time with nothing re-syncing it, which is the situation
 * this scheduled command exists to catch.
 */
function issuedInvoice(array $overrides = []): Invoice
{
    $today = Carbon::today(AppConfig::timezone());

    return Invoice::factory()->create([
        'due_date' => $today->copy()->addDays(30),
        'subscription_fee' => 100,
        'discount' => null,
        'discount_amount' => null,
        'paid_amount' => 0,
        ...$overrides,
    ]);
}

function expireDueDate(Invoice $invoice, int $daysAgo = 5): void
{
    $today = Carbon::today(AppConfig::timezone());

    Invoice::query()->whereKey($invoice->getKey())->update([
        'due_date' => $today->copy()->subDays($daysAgo),
    ]);

    $invoice->refresh();
}

it('marks an issued invoice as overdue once its due date has lapsed', function (): void {
    $invoice = issuedInvoice();
    expect($invoice->status)->toBe(Status::Issued);

    expireDueDate($invoice);

    $this->artisan('gym:invoices', ['--mark-overdue' => true])->assertSuccessful();

    expect($invoice->refresh()->status)->toBe(Status::Overdue);
});

it('marks a partially-paid invoice as overdue once its due date has lapsed', function (): void {
    $invoice = issuedInvoice(['paid_amount' => 40]);
    expect($invoice->status)->toBe(Status::Partial);

    expireDueDate($invoice);

    $this->artisan('gym:invoices', ['--mark-overdue' => true])->assertSuccessful();

    expect($invoice->refresh()->status)->toBe(Status::Overdue);
});

it('leaves an invoice not yet due untouched', function (): void {
    $invoice = issuedInvoice();

    $this->artisan('gym:invoices', ['--mark-overdue' => true])->assertSuccessful();

    expect($invoice->refresh()->status)->toBe(Status::Issued);
});

it('leaves a fully paid invoice untouched even after its due date lapses', function (): void {
    $invoice = issuedInvoice(['paid_amount' => 100]);
    expect($invoice->status)->toBe(Status::Paid)
        ->and($invoice->due_amount)->toBe(0.0);

    expireDueDate($invoice);

    $this->artisan('gym:invoices', ['--mark-overdue' => true])->assertSuccessful();

    expect($invoice->refresh()->status)->toBe(Status::Paid);
});

it('leaves a cancelled invoice untouched even after its due date lapses', function (): void {
    $invoice = issuedInvoice(['status' => 'cancelled']);
    expect($invoice->status)->toBe(Status::Cancelled)
        ->and($invoice->due_amount)->toBe(0.0);

    expireDueDate($invoice);

    $this->artisan('gym:invoices', ['--mark-overdue' => true])->assertSuccessful();

    expect($invoice->refresh()->status)->toBe(Status::Cancelled);
});

it('leaves a refunded invoice untouched even after its due date lapses', function (): void {
    $invoice = issuedInvoice(['paid_amount' => 100]);
    $invoice->transactions()->create([
        'type' => 'refund',
        'amount' => 100,
        'occurred_at' => now(),
        'payment_method' => 'cash',
    ]);
    $invoice->syncFromTransactions();
    expect($invoice->status)->toBe(Status::Refund)
        ->and($invoice->due_amount)->toBe(0.0);

    expireDueDate($invoice);

    $this->artisan('gym:invoices', ['--mark-overdue' => true])->assertSuccessful();

    expect($invoice->refresh()->status)->toBe(Status::Refund);
});

it('leaves an invoice with no due date untouched', function (): void {
    $invoice = issuedInvoice(['due_date' => null]);
    expect($invoice->status)->toBe(Status::Issued);

    $this->artisan('gym:invoices', ['--mark-overdue' => true])->assertSuccessful();

    expect($invoice->refresh()->status)->toBe(Status::Issued);
});

it('does nothing when --mark-overdue is not passed, even for a lapsed invoice', function (): void {
    $invoice = issuedInvoice();
    expireDueDate($invoice);

    $this->artisan('gym:invoices')->assertSuccessful();

    expect($invoice->refresh()->status)->toBe(Status::Issued);
});
