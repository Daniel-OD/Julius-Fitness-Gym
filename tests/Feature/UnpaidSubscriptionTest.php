<?php

use App\Enums\Status;
use App\Models\Invoice;
use App\Models\InvoiceTransaction;
use App\Models\Member;
use App\Models\Subscription;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * @return array{Subscription, Invoice}
 */
function unpaidSubscription(int $startOffset, int $length = 30): array
{
    $subscription = Subscription::factory()->create([
        'member_id' => Member::factory(),
        'start_date' => today()->addDays($startOffset)->toDateString(),
        'end_date' => today()->addDays($startOffset + $length)->toDateString(),
        'status' => Status::PendingPayment->value,
    ]);

    $invoice = Invoice::factory()->create([
        'subscription_id' => $subscription->id,
        'subscription_fee' => 100,
        'discount_amount' => 0,
        'paid_amount' => 0,
        'due_date' => today()->addWeek()->toDateString(),
        'status' => Status::Issued->value,
    ]);

    return [$subscription, $invoice];
}

function payInvoice(Invoice $invoice, float $amount): void
{
    InvoiceTransaction::create([
        'invoice_id' => $invoice->id,
        'type' => 'payment',
        'amount' => $amount,
        'occurred_at' => now(),
        'payment_method' => 'cash',
    ]);
}

it('never activates an unpaid or cancelled subscription from the daily command', function (int $startOffset, string $status): void {
    [$subscription] = unpaidSubscription($startOffset);
    $subscription->update(['status' => $status]);

    $this->artisan('gym:subscriptions')->assertSuccessful();

    expect($subscription->fresh()->status->value)->toBe($status);
})->with([
    'starts later' => [10],
    'running now' => [-5],
    'about to end' => [-29],
    'already ended' => [-60],
])->with([Status::PendingPayment->value, Status::Cancelled->value]);

it('keeps a subscription pending after a partial payment', function (): void {
    [$subscription, $invoice] = unpaidSubscription(0);

    payInvoice($invoice, 10);

    expect($subscription->fresh()->status)->toBe(Status::PendingPayment);
});

it('activates a pending subscription once its invoice is paid in full', function (): void {
    [$subscription, $invoice] = unpaidSubscription(0);

    payInvoice($invoice, (float) $invoice->fresh()->total_amount);

    expect($subscription->fresh()->status)->toBe(Status::Ongoing)
        ->and($subscription->fresh()->start_date->toDateString())->toBe(today()->toDateString());
});

it('marks a paid future subscription as upcoming', function (): void {
    [$subscription, $invoice] = unpaidSubscription(10);

    payInvoice($invoice, (float) $invoice->fresh()->total_amount);

    expect($subscription->fresh()->status)->toBe(Status::Upcoming);
});

it('gives the full period when payment arrives after the planned start', function (): void {
    [$subscription, $invoice] = unpaidSubscription(-45);

    payInvoice($invoice, (float) $invoice->fresh()->total_amount);

    expect($subscription->fresh()->start_date->toDateString())->toBe(today()->toDateString())
        ->and($subscription->fresh()->end_date->toDateString())->toBe(today()->addDays(30)->toDateString())
        ->and($subscription->fresh()->status)->toBe(Status::Ongoing);
});
