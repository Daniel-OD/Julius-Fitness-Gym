<?php

use App\Contracts\SettingsRepository;
use App\Helpers\Helpers;
use App\Models\Invoice;
use App\Models\Member;
use App\Models\Plan;
use App\Models\Subscription;
use App\Support\Invoices\InvoiceDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * @param  array<string, mixed>  $general
 */
function invoiceHtml(array $general, float $taxes = 0, float $discount = 0): string
{
    app(SettingsRepository::class)->put([
        'general' => array_merge(['gym_name' => 'Sala Test', 'currency' => 'RON', 'address' => 'Strada Sălii 1'], $general),
        'charges' => ['taxes' => $taxes],
    ]);

    $subscription = Subscription::factory()->create([
        'member_id' => Member::factory()->create(['address' => 'Strada Clientului 9', 'city' => 'Jibou'])->id,
        'plan_id' => Plan::factory()->create(['amount' => 200])->id,
    ]);

    $invoice = Invoice::factory()->create([
        'subscription_id' => $subscription->id,
        'subscription_fee' => 200,
        'discount_amount' => $discount,
        'paid_amount' => 0,
    ]);

    return view('invoices.document', InvoiceDocument::viewData($invoice))->render();
}

it('shows the company, its registered office and the gym separately, without VAT for a non-payer', function (): void {
    $html = invoiceHtml([
        'company_name' => 'Firma Test SRL',
        'company_cui' => '12345678',
        'company_address' => 'Strada Sediului 2',
        'company_vat_payer' => false,
    ], discount: 20);

    expect($html)
        ->toContain('Firma Test SRL', '12345678', 'Strada Sediului 2', 'Strada Sălii 1', 'Strada Clientului 9, Jibou')
        ->toContain(__('app.invoices.pdf.not_vat_payer'), Helpers::formatCurrency(180))
        ->toContain('data:image/png;base64,')
        ->not->toContain(__('app.invoices.pdf.total_without_vat'));
});

it('charges VAT on the discounted amount for a VAT payer', function (): void {
    $html = invoiceHtml(['company_name' => 'Firma Test SRL', 'company_vat_payer' => true], taxes: 21, discount: 24);

    // Discounts are stored as whole amounts: 24 gives a base of 180.17 and VAT of 37.83.
    expect($html)
        ->toContain(__('app.invoices.pdf.vat', ['rate' => 21]))
        ->toContain(Helpers::formatCurrency(180.17), Helpers::formatCurrency(37.83), Helpers::formatCurrency(218))
        ->not->toContain(__('app.invoices.pdf.not_vat_payer'));
});

it('renders without company details', function (): void {
    expect(invoiceHtml([]))
        ->toContain('Sala Test')
        ->not->toContain(__('app.invoices.pdf.not_vat_payer'));
});
