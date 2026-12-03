<?php

use App\Enums\Status;
use App\Models\Member;
use App\Models\Plan;
use App\Models\Subscription;
use App\Services\Subscriptions\SubscriptionRenewalService;

it('keeps a running subscription active when it is renewed early', function (): void {
    $member = Member::factory()->create();
    $plan = Plan::factory()->create(['amount' => 100, 'days' => 30, 'status' => 'active']);

    $subscription = Subscription::factory()->create([
        'member_id' => $member->id,
        'plan_id' => $plan->id,
        'start_date' => now()->subDays(5)->toDateString(),
        'end_date' => now()->addDays(25)->toDateString(),
        'status' => 'ongoing',
    ]);

    app(SubscriptionRenewalService::class)->renew($subscription, [
        'plan_id' => $plan->id,
        'start_date' => now()->addDays(25)->toDateString(),
        'end_date' => now()->addDays(55)->toDateString(),
    ]);

    expect($subscription->fresh()->status->value)->toBe('ongoing')
        ->and($member->fresh()->status)->toBe(Status::Active);
});

it('renews an already-expired subscription and marks it renewed', function (): void {
    $member = Member::factory()->create();
    $plan = Plan::factory()->create(['amount' => 100, 'days' => 30, 'status' => 'active']);

    $subscription = Subscription::factory()->create([
        'member_id' => $member->id,
        'plan_id' => $plan->id,
        'start_date' => now()->subDays(40)->toDateString(),
        'end_date' => now()->subDays(10)->toDateString(),
        'status' => 'expired',
    ]);

    $result = app(SubscriptionRenewalService::class)->renew($subscription, [
        'plan_id' => $plan->id,
        'start_date' => now()->toDateString(),
        'end_date' => now()->addDays(30)->toDateString(),
    ]);

    expect($subscription->fresh()->status->value)->toBe('renewed')
        ->and($result['subscription']->status)->toBe(Status::Ongoing)
        ->and($result['subscription']->renewed_from_subscription_id)->toBe($subscription->id);
});

it('creates a new subscription referencing the plan being renewed to', function (): void {
    $member = Member::factory()->create();
    $oldPlan = Plan::factory()->create(['amount' => 100, 'days' => 30, 'status' => 'active']);
    $newPlan = Plan::factory()->create(['amount' => 200, 'days' => 60, 'status' => 'active']);

    $subscription = Subscription::factory()->create([
        'member_id' => $member->id,
        'plan_id' => $oldPlan->id,
        'start_date' => now()->subDays(5)->toDateString(),
        'end_date' => now()->addDays(25)->toDateString(),
        'status' => 'ongoing',
    ]);

    $result = app(SubscriptionRenewalService::class)->renew($subscription, [
        'plan_id' => $newPlan->id,
        'start_date' => now()->addDays(25)->toDateString(),
    ]);

    $newSubscription = $result['subscription'];

    // Asked to start on the old end date, so it moves to the following day.
    expect($newSubscription->plan_id)->toBe($newPlan->id)
        ->and($newSubscription->end_date->toDateString())
        ->toBe(now()->addDays(26)->addDays(60)->toDateString());
});

it('generates an invoice for the new subscription using the plan fee', function (): void {
    $member = Member::factory()->create();
    $plan = Plan::factory()->create(['amount' => 150, 'days' => 30, 'status' => 'active']);

    $subscription = Subscription::factory()->create([
        'member_id' => $member->id,
        'plan_id' => $plan->id,
        'start_date' => now()->subDays(5)->toDateString(),
        'end_date' => now()->addDays(25)->toDateString(),
        'status' => 'ongoing',
    ]);

    $result = app(SubscriptionRenewalService::class)->renew($subscription, [
        'plan_id' => $plan->id,
        'start_date' => now()->addDays(25)->toDateString(),
        'invoice' => [
            'paid_amount' => 150,
        ],
    ]);

    $invoice = $result['invoice'];

    expect($invoice->subscription_id)->toBe($result['subscription']->id)
        ->and($invoice->subscription_fee)->toBe(150.0)
        ->and($invoice->status)->toBe(Status::Paid);
});

it('applies a discount percentage to the renewal invoice when no explicit amount is given', function (): void {
    $member = Member::factory()->create();
    $plan = Plan::factory()->create(['amount' => 200, 'days' => 30, 'status' => 'active']);

    $subscription = Subscription::factory()->create([
        'member_id' => $member->id,
        'plan_id' => $plan->id,
        'start_date' => now()->subDays(5)->toDateString(),
        'end_date' => now()->addDays(25)->toDateString(),
        'status' => 'ongoing',
    ]);

    $result = app(SubscriptionRenewalService::class)->renew($subscription, [
        'plan_id' => $plan->id,
        'start_date' => now()->addDays(25)->toDateString(),
        'invoice' => [
            'discount' => 10,
        ],
    ]);

    expect($result['invoice']->discount_amount)->toBe(20.0);
});
