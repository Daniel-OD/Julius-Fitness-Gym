<?php

use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Member;
use App\Models\Plan;
use App\Models\Subscription;
use App\Services\Analytics\AnalyticsService;
use App\Support\Analytics\AnalyticsDateRange;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-06-15', config('app.timezone')));
});

afterEach(function (): void {
    CarbonImmutable::setTestNow();
});

function juneRange(): AnalyticsDateRange
{
    return new AnalyticsDateRange(
        CarbonImmutable::parse('2026-06-01', config('app.timezone'))->startOfDay(),
        CarbonImmutable::parse('2026-06-30', config('app.timezone'))->endOfDay(),
    );
}

it('sums invoice totals and discounts into sales and discount figures', function (): void {
    $subscription = Subscription::factory()->create([
        'member_id' => Member::factory(),
        'plan_id' => Plan::factory()->create(['amount' => 100, 'days' => 30, 'status' => 'active'])->id,
        'start_date' => '2026-06-01',
        'end_date' => '2026-07-01',
        'status' => 'ongoing',
    ]);

    Invoice::factory()->create([
        'subscription_id' => $subscription->id,
        'date' => '2026-06-10',
        'subscription_fee' => 100,
        'discount' => 20,
        'discount_amount' => 20,
        'paid_amount' => 80,
        'status' => 'paid',
    ]);

    $metrics = app(AnalyticsService::class)->financialMetrics(juneRange());

    expect($metrics['discounts'])->toBe(20.0)
        ->and($metrics['collected_from_invoices'])->toBe(80.0);
});

it('nets refunds out of collected revenue', function (): void {
    $subscription = Subscription::factory()->create([
        'member_id' => Member::factory(),
        'plan_id' => Plan::factory()->create(['amount' => 100, 'days' => 30, 'status' => 'active'])->id,
        'start_date' => '2026-06-01',
        'end_date' => '2026-07-01',
        'status' => 'ongoing',
    ]);

    $invoice = Invoice::factory()->create([
        'subscription_id' => $subscription->id,
        'date' => '2026-06-05',
        'subscription_fee' => 100,
        'discount' => 0,
        'discount_amount' => 0,
        'paid_amount' => 100,
        'status' => 'paid',
    ]);

    $invoice->transactions()->create([
        'type' => 'refund',
        'amount' => 40,
        'occurred_at' => '2026-06-12',
        'payment_method' => 'cash',
    ]);
    $invoice->syncFromTransactions();

    $metrics = app(AnalyticsService::class)->financialMetrics(juneRange());

    expect($metrics['collected_from_invoices'])->toBe(60.0)
        ->and($metrics['refunds'])->toBe(40.0);
});

it('sums outstanding balances only from unpaid invoices issued on or before the reference date', function (): void {
    $subscription = Subscription::factory()->create([
        'member_id' => Member::factory(),
        'plan_id' => Plan::factory()->create(['amount' => 100, 'days' => 30, 'status' => 'active'])->id,
        'start_date' => '2026-06-01',
        'end_date' => '2026-07-01',
        'status' => 'ongoing',
    ]);

    Invoice::factory()->create([
        'subscription_id' => $subscription->id,
        'date' => '2026-06-05',
        'due_date' => '2026-06-20',
        'subscription_fee' => 100,
        'discount' => 0,
        'discount_amount' => 0,
        'paid_amount' => 30,
        'status' => 'partial',
    ]);

    $metrics = app(AnalyticsService::class)->financialMetrics(juneRange());

    expect($metrics['outstanding'])->toBe(70.0);
});

it('subtracts expenses from collected revenue to compute profit', function (): void {
    $subscription = Subscription::factory()->create([
        'member_id' => Member::factory(),
        'plan_id' => Plan::factory()->create(['amount' => 100, 'days' => 30, 'status' => 'active'])->id,
        'start_date' => '2026-06-01',
        'end_date' => '2026-07-01',
        'status' => 'ongoing',
    ]);

    Invoice::factory()->create([
        'subscription_id' => $subscription->id,
        'date' => '2026-06-05',
        'subscription_fee' => 100,
        'discount' => 0,
        'discount_amount' => 0,
        'paid_amount' => 100,
        'status' => 'paid',
    ]);

    Expense::factory()->create([
        'date' => '2026-06-10',
        'amount' => 35,
    ]);

    $metrics = app(AnalyticsService::class)->financialMetrics(juneRange());

    expect($metrics['expenses'])->toBe(35.0)
        ->and($metrics['profit'])->toBe(65.0);
});

it('never reports a negative profit even when expenses exceed collected revenue', function (): void {
    Expense::factory()->create([
        'date' => '2026-06-10',
        'amount' => 500,
    ]);

    $metrics = app(AnalyticsService::class)->financialMetrics(juneRange());

    expect($metrics['collected'])->toBe(0.0)
        ->and((float) $metrics['profit'])->toBe(0.0);
});
