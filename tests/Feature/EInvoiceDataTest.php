<?php

use App\Contracts\SettingsRepository;
use App\Models\Invoice;
use App\Models\Member;
use App\Models\Plan;
use App\Models\Subscription;
use App\Support\Invoices\EInvoiceData;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * @param  array<string, mixed>  $general
 * @return array<string, mixed>
 */
function eInvoiceSettings(float $taxes = 21, array $general = []): array
{
    $settings = [
        'general' => array_merge([
            'company_name' => 'Sala Test SRL',
            'company_cui' => 'RO00000000',
            'company_address' => 'Strada Sediului 2',
            'company_city' => 'Orașul Test',
            'company_county' => 'Sălaj',
            'company_vat_payer' => true,
        ], $general),
        'charges' => ['taxes' => $taxes],
    ];

    app(SettingsRepository::class)->put($settings);

    return $settings;
}

/**
 * @param  array<string, mixed>  $member
 */
function eInvoiceInvoice(array $member = [], float $discount = 0): Invoice
{
    $subscription = Subscription::factory()->create([
        'member_id' => Member::factory()->create(array_merge([
            'name' => 'Ana Test',
            'address' => 'Strada Exemplu 1',
            'city' => 'Cluj-Napoca',
            'state' => 'Cluj',
        ], $member))->id,
        'plan_id' => Plan::query()->where('name', 'Abonament lunar')->value('id')
            ?? Plan::factory()->create(['name' => 'Abonament lunar', 'amount' => 150])->id,
    ]);

    return Invoice::factory()->create([
        'subscription_id' => $subscription->id,
        'subscription_fee' => 150,
        'discount_amount' => $discount,
        'paid_amount' => 0,
    ]);
}

it('gives gross amounts that add up to the invoice total', function (): void {
    $settings = eInvoiceSettings();

    $data = EInvoiceData::from(eInvoiceInvoice(discount: 30), $settings);

    expect($data['line'])->toBe(['name' => 'Abonament lunar', 'quantity' => 1, 'price' => 182.0, 'vat_rate' => 21.0])
        ->and($data['discount'])->toBe(30.0)
        ->and($data['total'])->toBe(152.0)
        ->and($data['buyer']['county'])->toBe('Cluj')
        ->and(EInvoiceData::missing(eInvoiceInvoice(), $settings))->toBe([]);
});

it('lists what is missing before an invoice can be sent', function (): void {
    $settings = eInvoiceSettings(taxes: 0, general: ['company_cui' => '']);

    $missing = EInvoiceData::missing(eInvoiceInvoice(['city' => null, 'state' => null]), $settings);

    expect($missing)->toBe(['seller.cui', 'buyer.city', 'buyer.county', 'line.vat_rate']);
});

it('flags VAT charged by a company that is not a VAT payer', function (): void {
    $settings = eInvoiceSettings(general: ['company_vat_payer' => false]);

    $invoice = eInvoiceInvoice();

    expect(EInvoiceData::from($invoice, $settings)['line']['vat_rate'])->toBe(0.0)
        ->and(EInvoiceData::missing($invoice, $settings))->toBe(['seller.vat_payer']);
});
