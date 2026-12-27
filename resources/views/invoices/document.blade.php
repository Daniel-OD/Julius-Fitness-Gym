<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <title>{{ __('app.invoices.pdf.title', ['number' => $invoice->number]) }}</title>
    <style>
        /* DejaVu Sans ships with DomPDF and has the Romanian diacritics. */
        @page { size: A4 portrait; margin: 0; }
        body { margin: 0; font-family: 'DejaVu Sans', sans-serif; color: #17181c; font-size: 9pt; line-height: 1.35; }
        table { border-collapse: collapse; width: 100%; }
        td, th { vertical-align: top; padding: 0; }
        .bar { background: #ff5a1f; height: 7px; }
        .page { padding: 30px 40px 0 40px; }
        .right { text-align: right; }
        .muted { color: #6b6e76; }
        .gym { font-size: 15pt; font-weight: bold; text-transform: uppercase; }
        .title { font-size: 27pt; font-weight: bold; letter-spacing: 2px; line-height: 1; text-transform: uppercase; }
        .meta td { padding: 2px 0; }
        .label { font-size: 7pt; font-weight: bold; letter-spacing: 1.5px; color: #e04a12; text-transform: uppercase; margin-bottom: 6px; }
        .name { font-size: 11pt; font-weight: bold; margin-bottom: 3px; }
        td.box { background: #f4f4f5; padding: 14px 16px; }
        .items { margin-top: 26px; }
        .items th { background: #17181c; color: #fff; font-size: 7pt; letter-spacing: .8px; text-transform: uppercase; padding: 9px 8px; text-align: right; }
        .items td { padding: 11px 8px; border-bottom: 1px solid #e4e4e7; text-align: right; white-space: nowrap; }
        .items .left { text-align: left; white-space: normal; }
        .sum td { padding: 5px 10px; }
        .total { background: #17181c; color: #fff; }
        .total td { padding: 13px 14px; font-size: 14pt; font-weight: bold; }
        .status { display: inline-block; border: 2px solid #e04a12; color: #e04a12; border-radius: 6px; padding: 5px 14px; font-weight: bold; letter-spacing: 2px; font-size: 10pt; text-transform: uppercase; }
        .foot { position: fixed; left: 40px; right: 40px; bottom: 26px; border-top: 1px solid #e4e4e7; padding-top: 10px; font-size: 7.5pt; color: #6b6e76; }
    </style>
</head>

<body>
    @php
        $general = fn (string $key): string => trim((string) data_get($settings, "general.{$key}", ''));
        $money = fn (float $value): string => \App\Helpers\Helpers::formatCurrency($value);

        $gymName = $general('gym_name') ?: 'Julius Fitness Gym';
        $sellerName = $general('company_name');
        $sellerAddress = collect([$general('company_address'), $general('company_city'), $general('company_county')])->filter()->implode(', ');
        $vatPayer = (bool) data_get($settings, 'general.company_vat_payer', false);

        $fee = max((float) $invoice->subscription_fee, 0);
        $tax = max((float) $invoice->tax, 0);
        $discount = max((float) $invoice->discount_amount, 0);
        $total = max((float) $invoice->total_amount, 0);
        $paid = max((float) $invoice->paid_amount, 0);
        $due = max((float) $invoice->due_amount, 0);

        // The invoice keeps the VAT amount, not the rate. Amounts are whole, so trust the configured rate when it matches.
        $configuredRate = \App\Support\Billing\TaxRate::fromSettings($settings);
        $rate = match (true) {
            $fee <= 0 || $tax <= 0 => 0.0,
            round($fee * $configuredRate / 100) === round($tax) => $configuredRate,
            default => round($tax / $fee * 100, 2),
        };

        // The discount is taken off the amount with VAT, so VAT is owed only on what is left.
        $showVat = $vatPayer && $rate > 0;
        $discountNet = $showVat ? round($discount / (1 + $rate / 100), 2) : $discount;
        $discountVat = $discount - $discountNet;

        $address = collect([$member?->address, $member?->city, $member?->state])->filter()->implode(', ');
    @endphp

    <div class="bar"></div>

    <div class="foot">
        <table>
            <tr>
                <td>{{ __('app.invoices.pdf.no_signature') }}</td>
                <td class="right">{{ __('app.invoices.pdf.footer_tagline') }}</td>
            </tr>
        </table>
    </div>

    <div class="page">
        <table>
            <tr>
                @if ($logo_data_uri)
                    <td style="width: 74px;"><img src="{{ $logo_data_uri }}" alt="" style="width: 62px; height: 62px;"></td>
                @endif
                <td style="padding-top: 8px;">
                    <div class="gym">{{ $gymName }}</div>
                    <div class="muted">
                        @if ($general('address') !== '')
                            <div>{{ __('app.invoices.pdf.place_of_business') }}: {{ collect([$general('address'), $general('city')])->filter()->implode(', ') }}</div>
                        @endif
                        <div>{{ collect([$general('gym_contact'), $general('gym_email')])->filter()->implode(' · ') }}</div>
                    </div>
                </td>
                <td class="right" style="width: 250px;">
                    <div class="title">{{ __('app.invoices.pdf.heading') }}</div>
                    <table class="meta" style="margin-top: 10px;">
                        <tr>
                            <td class="right muted">{{ __('app.invoices.pdf.number') }}</td>
                            <td class="right" style="padding-left: 10px;"><b>{{ $invoice->number }}</b></td>
                        </tr>
                        <tr>
                            <td class="right muted">{{ __('app.invoices.pdf.issue_date') }}</td>
                            <td class="right">{{ $invoice->date?->format('d.m.Y') }}</td>
                        </tr>
                        @if ($invoice->due_date)
                            <tr>
                                <td class="right muted">{{ __('app.fields.due_date') }}</td>
                                <td class="right">{{ $invoice->due_date->format('d.m.Y') }}</td>
                            </tr>
                        @endif
                    </table>
                </td>
            </tr>
        </table>

        <table style="margin-top: 28px;">
            <tr>
                <td class="box" style="width: 49%;">
                    <div class="label">{{ __('app.invoices.pdf.seller') }}</div>
                    <div class="name">{{ $sellerName ?: $gymName }}</div>
                    @foreach (['company_cui', 'company_reg_com'] as $key)
                        @if ($general($key) !== '')
                            <div>{{ __("app.invoices.pdf.{$key}") }}: {{ $general($key) }}</div>
                        @endif
                    @endforeach
                    @if ($sellerAddress !== '')
                        <div>{{ __('app.invoices.pdf.registered_office') }}: {{ $sellerAddress }}</div>
                    @endif
                    @foreach (['company_capital', 'company_iban'] as $key)
                        @if ($general($key) !== '')
                            <div>{{ __("app.invoices.pdf.{$key}") }}: {{ $general($key) }}</div>
                        @endif
                    @endforeach
                </td>
                <td style="width: 2%;"></td>
                <td class="box" style="width: 49%;">
                    <div class="label">{{ __('app.invoices.pdf.buyer') }}</div>
                    <div class="name">{{ $member?->name ?? '-' }}</div>
                    @if ($address !== '')
                        <div>{{ $address }}</div>
                    @endif
                    @if (filled($member?->code))
                        <div>{{ __('app.invoices.pdf.member_code') }}: {{ $member->code }}</div>
                    @endif
                    @if (filled($member?->email))
                        <div>{{ $member->email }}</div>
                    @endif
                    @if (filled($member?->contact))
                        <div>{{ $member->contact }}</div>
                    @endif
                </td>
            </tr>
        </table>

        <table class="items">
            <tr>
                <th class="left" style="width: 22px;">{{ __('app.invoices.pdf.line_no') }}</th>
                <th class="left">{{ __('app.invoices.pdf.description') }}</th>
                <th>{{ __('app.invoices.pdf.unit') }}</th>
                <th>{{ __('app.invoices.pdf.quantity') }}</th>
                <th>{{ __('app.invoices.pdf.unit_price') }}</th>
                <th>{{ __('app.invoices.pdf.value') }}</th>
                @if ($showVat)
                    <th>{{ __('app.invoices.pdf.vat', ['rate' => $rate + 0]) }}</th>
                @endif
            </tr>
            <tr>
                <td class="left muted">1</td>
                <td class="left">
                    <b>{{ $plan?->name ?? __('app.invoices.pdf.membership') }}</b>
                    @if ($subscription)
                        <div class="muted">{{ __('app.invoices.pdf.billing_cycle') }}: {{ $subscription->start_date?->format('d.m.Y') }} – {{ $subscription->end_date?->format('d.m.Y') }}</div>
                    @endif
                </td>
                <td>{{ __('app.invoices.pdf.piece') }}</td>
                <td>1</td>
                <td>{{ $money($fee) }}</td>
                <td>{{ $money($fee) }}</td>
                @if ($showVat)
                    <td>{{ $money($tax) }}</td>
                @endif
            </tr>
            @if ($discount > 0)
                <tr>
                    <td class="left muted">2</td>
                    <td class="left">
                        <b>{{ __('app.fields.discount') }}</b>
                        @if (filled($invoice->discount_note))
                            <div class="muted">{{ $invoice->discount_note }}</div>
                        @endif
                    </td>
                    <td>{{ __('app.invoices.pdf.piece') }}</td>
                    <td>1</td>
                    <td>-{{ $money($discountNet) }}</td>
                    <td>-{{ $money($discountNet) }}</td>
                    @if ($showVat)
                        <td>-{{ $money($discountVat) }}</td>
                    @endif
                </tr>
            @endif
        </table>

        <table style="margin-top: 20px;">
            <tr>
                <td style="padding-top: 6px;">
                    <span class="status">{{ $invoice->getDisplayStatusLabel() }}</span>
                    @if ($sellerName !== '' && ! $vatPayer)
                        <div style="margin-top: 16px; font-size: 8pt;">{{ __('app.invoices.pdf.not_vat_payer') }}</div>
                    @endif
                </td>
                <td style="width: 290px;">
                    <table class="sum">
                        <tr>
                            <td class="muted">{{ $showVat ? __('app.invoices.pdf.total_without_vat') : __('app.invoices.pdf.subtotal') }}</td>
                            <td class="right">{{ $money($showVat ? $fee - $discountNet : $fee) }}</td>
                        </tr>
                        @if ($showVat)
                            <tr>
                                <td class="muted">{{ __('app.invoices.pdf.vat', ['rate' => $rate + 0]) }}</td>
                                <td class="right">{{ $money($tax - $discountVat) }}</td>
                            </tr>
                        @else
                            @if ($discount > 0)
                                <tr>
                                    <td class="muted">{{ __('app.fields.discount') }}</td>
                                    <td class="right">-{{ $money($discount) }}</td>
                                </tr>
                            @endif
                            @if ($tax > 0)
                                <tr>
                                    <td class="muted">{{ __('app.fields.tax') }}</td>
                                    <td class="right">{{ $money($tax) }}</td>
                                </tr>
                            @endif
                        @endif
                        @if ($paid > 0 && $due > 0)
                            <tr>
                                <td class="muted">{{ __('app.fields.paid') }}</td>
                                <td class="right">{{ $money($paid) }}</td>
                            </tr>
                            <tr>
                                <td class="muted">{{ __('app.invoices.pdf.total_due') }}</td>
                                <td class="right">{{ $money($due) }}</td>
                            </tr>
                        @endif
                    </table>
                    <table class="total" style="margin-top: 8px;">
                        <tr>
                            <td>{{ __('app.invoices.pdf.total') }}</td>
                            <td class="right">{{ $money($total) }}</td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>
    </div>
</body>

</html>
