<?php

use App\Contracts\SettingsRepository;
use App\Jobs\SendInvoiceIssuedEmail;
use App\Jobs\SendInvoicePaymentReceiptEmail;
use App\Models\Invoice;
use App\Models\Member;
use App\Models\Subscription;
use App\Services\Closing\DayLedger;
use App\Support\AppConfig;
use App\Support\Invoices\InvoiceDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    app(SettingsRepository::class)->put([
        'invoice' => ['prefix' => 'GY'],
        'notifications' => ['email' => ['enabled' => true, 'auto_send_invoice_issued' => true, 'auto_send_payment_receipt' => true]],
    ]);

    Bus::fake([SendInvoiceIssuedEmail::class, SendInvoicePaymentReceiptEmail::class]);
});

function unpaidSale(): Invoice
{
    return Invoice::factory()->create([
        'subscription_id' => Subscription::factory()->create([
            'member_id' => Member::factory()->create()->id,
        ])->id,
        'date' => now()->subDays(3)->toDateString(),
        'subscription_fee' => 150,
        'discount_amount' => 0,
        'paid_amount' => 0,
    ]);
}

function pay(Invoice $invoice, string $method, float $amount): Invoice
{
    $invoice->transactions()->create(['type' => 'payment', 'amount' => $amount, 'occurred_at' => now(), 'payment_method' => $method]);

    return $invoice->refresh();
}

it('issues nothing for a sale that is not paid', function (): void {
    $invoice = unpaidSale();

    expect($invoice->isIssued())->toBeFalse()
        ->and(InvoiceDocument::canRender($invoice))->toBeFalse();

    Bus::assertNotDispatched(SendInvoiceIssuedEmail::class);
});

it('issues and emails one invoice once an online payment covers the sale', function (): void {
    $invoice = unpaidSale();
    $invoice = pay($invoice, 'online', (float) $invoice->total_amount);

    expect($invoice->isIssued())->toBeTrue()
        ->and($invoice->number)->toBe('WEB-1')
        ->and($invoice->date->toDateString())->toBe(now(AppConfig::timezone())->toDateString())
        ->and(InvoiceDocument::canRender($invoice))->toBeTrue();

    $invoice->update(['discount_note' => 'edited later']);

    expect($invoice->refresh()->number)->toBe('WEB-1');
    Bus::assertDispatchedTimes(SendInvoiceIssuedEmail::class, 1);
    Bus::assertNotDispatched(SendInvoicePaymentReceiptEmail::class);
});

it('keeps the series without gaps and leaves desk payments without an invoice', function (): void {
    $first = unpaidSale();
    pay($first, 'online', (float) $first->total_amount);

    foreach (['cash', 'card'] as $method) {
        $desk = unpaidSale();
        $desk = pay($desk, $method, (float) $desk->total_amount);

        expect($desk->isIssued())->toBeFalse()->and($desk->number)->not->toStartWith('WEB-');
    }

    $second = unpaidSale();

    expect(pay($second, 'stripe', (float) $second->total_amount)->number)->toBe('WEB-2');
    Bus::assertDispatchedTimes(SendInvoiceIssuedEmail::class, 2);
    Bus::assertNotDispatched(SendInvoicePaymentReceiptEmail::class);
});

it('issues nothing when part of the money was taken at the desk', function (): void {
    $invoice = unpaidSale();
    pay($invoice, 'cash', 50);
    $invoice = pay($invoice, 'online', (float) $invoice->due_amount);

    expect($invoice->isIssued())->toBeFalse();
});

it('still counts desk money in the day ledger, without an invoice number', function (): void {
    $invoice = unpaidSale();
    $invoice = pay($invoice, 'cash', (float) $invoice->total_amount);
    $today = now(AppConfig::timezone())->toDateString();

    expect(app(DayLedger::class)->totals($today)['cash'])->toBe((float) $invoice->total_amount)
        ->and(app(DayLedger::class)->entries($today, $today)->firstWhere('kind', 'subscription')['invoice'])->toBe('');
});
