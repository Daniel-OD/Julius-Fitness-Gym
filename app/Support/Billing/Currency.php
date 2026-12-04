<?php

namespace App\Support\Billing;

use Illuminate\Support\Number;
use NumberFormatter;

final class Currency
{
    /**
     * @param  array<string, mixed>  $settings
     */
    public static function codeFromSettings(array $settings, string $defaultCode = 'USD'): string
    {
        $currency = $settings['general']['currency'] ?? null;

        return filled($currency) ? (string) $currency : $defaultCode;
    }

    public static function format(?float $value, string $currencyCode): string
    {
        $amount = round($value ?? 0, 2);

        // Whole amounts stay short; anything with a fraction keeps both decimals.
        return Number::currency($amount, $currencyCode, null, $amount === floor($amount) ? 0 : 2);
    }

    public static function symbol(string $currencyCode): string
    {
        $formatter = new NumberFormatter('en'."@currency={$currencyCode}", NumberFormatter::CURRENCY);

        return $formatter->getSymbol(NumberFormatter::CURRENCY_SYMBOL) ?: '';
    }
}
