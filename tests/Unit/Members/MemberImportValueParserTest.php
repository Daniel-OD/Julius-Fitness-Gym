<?php

use App\Support\Members\MemberImportValueParser;

it('reads amounts with thousands and decimal separators', function (?string $value, ?float $expected): void {
    expect((new MemberImportValueParser)->parseAmount($value))->toBe($expected);
})->with([
    'dot for thousands' => ['1.200', 1200.0],
    'comma for thousands' => ['1,200', 1200.0],
    'Romanian format' => ['1.200,50', 1200.5],
    'English format' => ['1,200.50', 1200.5],
    'space for thousands' => ['1 200,50', 1200.5],
    'several thousands groups' => ['1.200.000,50', 1200000.5],
    'thousands with currency' => ['1.200 lei', 1200.0],
    'negative thousands' => ['-1.200,50', -1200.5],
    'whole number' => ['200', 200.0],
    'decimal comma' => ['200,50', 200.5],
    'decimal dot' => ['200.50', 200.5],
    'one decimal' => ['200,5', 200.5],
    'currency' => ['200 lei', 200.0],
    'currency with a full stop' => ['200 lei.', 200.0],
    'currency with a full stop in front' => ['Lei. 200', 200.0],
    'negative' => ['-50', -50.0],
    'less than one' => ['0.500', 0.5],
    'empty' => ['', null],
    'missing' => [null, null],
    'text' => ['abc', null],
    'broken groups' => ['1.20.50', null],
]);

it('reads dates that exist', function (string $value, string $expected): void {
    expect((new MemberImportValueParser)->parseDate($value))->toBe($expected);
})->with([
    'ISO' => ['2026-03-15', '2026-03-15'],
    'dots' => ['15.03.2026', '2026-03-15'],
    'slashes' => ['15/03/2026', '2026-03-15'],
    'dashes' => ['15-03-2026', '2026-03-15'],
    'ISO with time' => ['2026-03-15 00:00:00', '2026-03-15'],
    'dots with time' => ['15.03.2026 10:30', '2026-03-15'],
    'surrounding spaces' => [' 15.03.2026 ', '2026-03-15'],
    'month first when the day cannot be a month' => ['01/25/2026', '2026-01-25'],
    'day first when both are possible' => ['1/2/2026', '2026-02-01'],
    'leap day' => ['29.02.2028', '2028-02-29'],
    'written month' => ['15 March 2026', '2026-03-15'],
]);

it('refuses dates that do not exist or are incomplete', function (?string $value): void {
    expect((new MemberImportValueParser)->parseDate($value))->toBeNull();
})->with([
    'February 31' => ['31.02.2026'],
    'February 31, year first' => ['2026/02/31'],
    'February 31, written month' => ['31 February 2026'],
    'February 29 outside a leap year' => ['29.02.2026'],
    'month 13' => ['2026-13-45'],
    'day 45' => ['45/01/2026'],
    'two-digit year with dots' => ['15.03.26'],
    'two-digit year with slashes' => ['15/03/26'],
    'time only' => ['10:30'],
    'text' => ['abc'],
    'empty' => [''],
    'missing' => [null],
]);
