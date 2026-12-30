<?php

namespace App\Support\Invoices;

use App\Models\Invoice;
use App\Support\Billing\TaxRate;
use App\Support\Data;

/**
 * The content of a membership invoice as any e-Factura provider needs it.
 *
 * Amounts include VAT and the discount is a gross amount, so the provider computes VAT
 * on what the member actually pays and the total matches the invoice in the app.
 */
final class EInvoiceData
{
    /**
     * @param  array<string, mixed>  $settings
     * @return array{
     *   number: string,
     *   date: string,
     *   due_date: string|null,
     *   seller: array{name: string, cui: string, reg_com: string, address: string, city: string, county: string, iban: string, vat_payer: bool},
     *   buyer: array{name: string, address: string, city: string, county: string, country: string, email: string},
     *   line: array{name: string, quantity: int, price: float, vat_rate: float},
     *   discount: float,
     *   total: float,
     * }
     */
    public static function from(Invoice $invoice, array $settings): array
    {
        $invoice = InvoiceDocument::loadForRendering($invoice);
        $member = $invoice->subscription?->member;
        $plan = $invoice->subscription?->plan;
        $vatPayer = (bool) data_get($settings, 'general.company_vat_payer', false);
        $text = fn (mixed $value): string => trim(Data::string($value));

        return [
            'number' => $text($invoice->number),
            'date' => $invoice->date->toDateString(),
            'due_date' => $invoice->due_date?->toDateString(),
            'seller' => [
                'name' => $text(data_get($settings, 'general.company_name')),
                'cui' => $text(data_get($settings, 'general.company_cui')),
                'reg_com' => $text(data_get($settings, 'general.company_reg_com')),
                // The registered office, which may differ from the gym's address.
                'address' => $text(data_get($settings, 'general.company_address')),
                'city' => $text(data_get($settings, 'general.company_city')),
                'county' => $text(data_get($settings, 'general.company_county')),
                'iban' => $text(data_get($settings, 'general.company_iban')),
                'vat_payer' => $vatPayer,
            ],
            // No CNP: it is optional for individuals, and the app does not collect it.
            'buyer' => [
                'name' => $text($member?->name),
                'address' => $text($member?->address),
                'city' => $text($member?->city),
                'county' => $text($member?->state),
                'country' => $text($member?->country),
                'email' => $text($member?->email),
            ],
            'line' => [
                'name' => $text($plan?->name),
                'quantity' => 1,
                'price' => round((float) $invoice->subscription_fee + (float) $invoice->tax, 2),
                'vat_rate' => $vatPayer ? TaxRate::fromSettings($settings) : 0.0,
            ],
            'discount' => round((float) $invoice->discount_amount, 2),
            'total' => round((float) $invoice->total_amount, 2),
        ];
    }

    /**
     * What still has to be filled in before the invoice can be sent.
     *
     * @param  array<string, mixed>  $settings
     * @return list<string> Dot paths into the array returned by from().
     */
    public static function missing(Invoice $invoice, array $settings): array
    {
        $data = self::from($invoice, $settings);

        $missing = array_values(array_filter(
            ['number', 'date', 'seller.name', 'seller.cui', 'seller.address', 'seller.city', 'seller.county', 'buyer.name', 'buyer.address', 'buyer.city', 'buyer.county', 'line.name'],
            fn (string $path): bool => data_get($data, $path) === '',
        ));

        if ($data['seller']['vat_payer'] && $data['line']['vat_rate'] <= 0) {
            $missing[] = 'line.vat_rate';
        }

        // A company outside the VAT system must not have charged VAT.
        if (! $data['seller']['vat_payer'] && $data['line']['price'] > round((float) $invoice->subscription_fee, 2)) {
            $missing[] = 'seller.vat_payer';
        }

        return $missing;
    }
}
