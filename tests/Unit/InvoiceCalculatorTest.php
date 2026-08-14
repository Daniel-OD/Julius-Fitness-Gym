<?php

use App\Support\Billing\InvoiceCalculator;

it('rounds fractional amounts to 2 decimals instead of whole currency units', function (): void {
    $summary = InvoiceCalculator::summary(
        fee: 49.99,
        taxRatePercent: 0.0,
        discountAmount: 0.0,
        paidAmount: 0.0,
    );

    expect($summary['fee'])->toBe(49.99)
        ->and($summary['total'])->toBe(49.99)
        ->and($summary['due'])->toBe(49.99);
});

it('rounds tax and totals to 2 decimals', function (): void {
    $summary = InvoiceCalculator::summary(
        fee: 100.0,
        taxRatePercent: 19.5,
        discountAmount: 10.555,
        paidAmount: 50.005,
    );

    expect($summary['tax'])->toBe(19.5)
        ->and($summary['discount_amount'])->toBe(10.56)
        ->and($summary['total'])->toBe(108.94)
        ->and($summary['paid'])->toBe(50.01)
        ->and($summary['due'])->toBe(58.93);
});

it('clamps a discount larger than the fee to the fee amount, never a negative total', function (): void {
    $summary = InvoiceCalculator::summary(
        fee: 50.0,
        taxRatePercent: 0.0,
        discountAmount: 200.0,
        paidAmount: 0.0,
    );

    expect($summary['discount_amount'])->toBe(50.0)
        ->and($summary['total'])->toBe(0.0)
        ->and($summary['due'])->toBe(0.0);
});

it('handles a zero-fee plan without producing negative or NaN figures', function (): void {
    $summary = InvoiceCalculator::summary(
        fee: 0.0,
        taxRatePercent: 19.0,
        discountAmount: 0.0,
        paidAmount: 0.0,
    );

    expect($summary['fee'])->toBe(0.0)
        ->and($summary['tax'])->toBe(0.0)
        ->and($summary['total'])->toBe(0.0)
        ->and($summary['due'])->toBe(0.0);
});

it('clamps an overpayment to the invoice total, leaving nothing due', function (): void {
    $summary = InvoiceCalculator::summary(
        fee: 100.0,
        taxRatePercent: 0.0,
        discountAmount: 0.0,
        paidAmount: 500.0,
    );

    expect($summary['paid'])->toBe(100.0)
        ->and($summary['due'])->toBe(0.0);
});

it('treats negative fee, discount, and paid amounts as zero rather than propagating them', function (): void {
    $summary = InvoiceCalculator::summary(
        fee: -50.0,
        taxRatePercent: 10.0,
        discountAmount: -20.0,
        paidAmount: -10.0,
    );

    expect($summary['fee'])->toBe(0.0)
        ->and($summary['discount_amount'])->toBe(0.0)
        ->and($summary['paid'])->toBe(0.0)
        ->and($summary['total'])->toBe(0.0)
        ->and($summary['due'])->toBe(0.0);
});

it('ignores a negative tax rate rather than crediting the invoice', function (): void {
    $summary = InvoiceCalculator::summary(
        fee: 100.0,
        taxRatePercent: -15.0,
        discountAmount: 0.0,
        paidAmount: 0.0,
    );

    expect($summary['tax'])->toBe(0.0)
        ->and($summary['total'])->toBe(100.0);
});
