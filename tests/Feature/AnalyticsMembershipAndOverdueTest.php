<?php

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

function juneMembershipRange(): AnalyticsDateRange
{
    return new AnalyticsDateRange(
        CarbonImmutable::parse('2026-06-01', config('app.timezone'))->startOfDay(),
        CarbonImmutable::parse('2026-06-30', config('app.timezone'))->endOfDay(),
    );
}

// ─── membershipMetrics ─────────────────────────────────────────────────────

it('counts only members with a subscription spanning the reference date as active', function (): void {
    $plan = Plan::factory()->create(['amount' => 100, 'days' => 30, 'status' => 'active']);

    $activeMember = Member::factory()->create();
    Subscription::factory()->create([
        'member_id' => $activeMember->id,
        'plan_id' => $plan->id,
        'start_date' => '2026-06-01',
        'end_date' => '2026-06-30',
        'status' => 'ongoing',
    ]);

    $lapsedMember = Member::factory()->create();
    Subscription::factory()->create([
        'member_id' => $lapsedMember->id,
        'plan_id' => $plan->id,
        'start_date' => '2026-01-01',
        'end_date' => '2026-01-31',
        'status' => 'expired',
    ]);

    $metrics = app(AnalyticsService::class)->membershipMetrics(juneMembershipRange());

    expect($metrics['active_members'])->toBe(1);
});

it('counts new signups by member creation date within the range', function (): void {
    Member::factory()->create(['created_at' => '2026-06-10']);
    Member::factory()->create(['created_at' => '2026-05-15']);

    $metrics = app(AnalyticsService::class)->membershipMetrics(juneMembershipRange());

    expect($metrics['new_signups'])->toBe(1);
});

it('counts renewals by subscriptions linked to a prior subscription starting in range', function (): void {
    $plan = Plan::factory()->create(['amount' => 100, 'days' => 30, 'status' => 'active']);
    $member = Member::factory()->create();

    $original = Subscription::factory()->create([
        'member_id' => $member->id,
        'plan_id' => $plan->id,
        'start_date' => '2026-05-01',
        'end_date' => '2026-05-31',
        'status' => 'renewed',
    ]);

    Subscription::factory()->create([
        'member_id' => $member->id,
        'plan_id' => $plan->id,
        'renewed_from_subscription_id' => $original->id,
        'start_date' => '2026-06-01',
        'end_date' => '2026-06-30',
        'status' => 'ongoing',
    ]);

    $metrics = app(AnalyticsService::class)->membershipMetrics(juneMembershipRange());

    expect($metrics['renewals'])->toBe(1);
});

it('counts subscriptions that expired in range without being renewed', function (): void {
    $plan = Plan::factory()->create(['amount' => 100, 'days' => 30, 'status' => 'active']);
    $member = Member::factory()->create();

    Subscription::factory()->create([
        'member_id' => $member->id,
        'plan_id' => $plan->id,
        'start_date' => '2026-05-15',
        'end_date' => '2026-06-15',
        'status' => 'expired',
    ]);

    $metrics = app(AnalyticsService::class)->membershipMetrics(juneMembershipRange());

    expect($metrics['expired_not_renewed'])->toBe(1);
});

// ─── expiringSubscriptionsCount ─────────────────────────────────────────────

it('counts subscriptions ending within the configured expiring window', function (): void {
    $plan = Plan::factory()->create(['amount' => 100, 'days' => 30, 'status' => 'active']);
    $member = Member::factory()->create();

    Subscription::factory()->create([
        'member_id' => $member->id,
        'plan_id' => $plan->id,
        'start_date' => '2026-06-01',
        'end_date' => '2026-06-20',
        'status' => 'expiring',
    ]);

    $farOut = Member::factory()->create();
    Subscription::factory()->create([
        'member_id' => $farOut->id,
        'plan_id' => $plan->id,
        'start_date' => '2026-06-01',
        'end_date' => '2026-08-01',
        'status' => 'ongoing',
    ]);

    $count = app(AnalyticsService::class)->expiringSubscriptionsCount(
        CarbonImmutable::parse('2026-06-15', config('app.timezone')),
    );

    expect($count)->toBe(1);
});

// ─── overdueInvoicesCount ────────────────────────────────────────────────────

it('counts overdue invoices with an outstanding balance', function (): void {
    $plan = Plan::factory()->create(['amount' => 100, 'days' => 30, 'status' => 'active']);
    $member = Member::factory()->create();
    $subscription = Subscription::factory()->create([
        'member_id' => $member->id,
        'plan_id' => $plan->id,
        'start_date' => '2026-05-01',
        'end_date' => '2026-06-01',
        'status' => 'ongoing',
    ]);

    // Invoice::created() runs syncFromTransactions(), which derives status/due_amount
    // from the due date rather than trusting a literal 'status' passed at creation —
    // a due date already in the past settles the invoice into 'overdue' automatically.
    Invoice::factory()->create([
        'subscription_id' => $subscription->id,
        'date' => '2026-05-01',
        'due_date' => '2026-05-10',
        'subscription_fee' => 100,
        'discount' => 0,
        'discount_amount' => 0,
        'paid_amount' => 0,
        'status' => 'issued',
    ]);

    expect(app(AnalyticsService::class)->overdueInvoicesCount())->toBe(1);
});

it('does not count paid invoices toward the overdue count', function (): void {
    $plan = Plan::factory()->create(['amount' => 100, 'days' => 30, 'status' => 'active']);
    $member = Member::factory()->create();
    $subscription = Subscription::factory()->create([
        'member_id' => $member->id,
        'plan_id' => $plan->id,
        'start_date' => '2026-05-01',
        'end_date' => '2026-06-01',
        'status' => 'ongoing',
    ]);

    Invoice::factory()->create([
        'subscription_id' => $subscription->id,
        'date' => '2026-05-01',
        'due_date' => '2026-05-10',
        'subscription_fee' => 100,
        'discount' => 0,
        'discount_amount' => 0,
        'paid_amount' => 100,
        'status' => 'paid',
    ]);

    expect(app(AnalyticsService::class)->overdueInvoicesCount())->toBe(0);
});
