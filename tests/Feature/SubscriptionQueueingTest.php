<?php

use App\Enums\Status;
use App\Models\Member;
use App\Models\Plan;
use App\Models\Subscription;
use App\Services\CheckIns\CheckInService;
use App\Services\Subscriptions\SubscriptionRenewalService;
use Illuminate\Support\Carbon;

beforeEach(function (): void {
    Carbon::setTestNow('2026-12-03 10:00:00');
});

afterEach(function (): void {
    Carbon::setTestNow();
});

function runningSubscription(Member $member, Plan $plan, string $end = '2026-12-20', string $status = 'ongoing'): Subscription
{
    return Subscription::factory()->create([
        'member_id' => $member->id,
        'plan_id' => $plan->id,
        'start_date' => '2026-11-20',
        'end_date' => $end,
        'status' => $status,
    ]);
}

it('starts a renewal the day after the current subscription ends', function (): void {
    $member = Member::factory()->create();
    $plan = Plan::factory()->create(['days' => 30, 'status' => 'active']);
    $current = runningSubscription($member, $plan);

    $new = app(SubscriptionRenewalService::class)->renew($current, [
        'plan_id' => $plan->id,
        'start_date' => '2026-12-03',
        'end_date' => '2027-01-02',
    ])['subscription'];

    expect($new->start_date->toDateString())->toBe('2026-12-21')
        ->and($new->end_date->toDateString())->toBe('2027-01-20')
        ->and($new->status)->toBe(Status::Upcoming)
        ->and(app(CheckInService::class)->activeSubscriptionFor($member->id)?->id)->toBe($current->id);
});

it('marks the old subscription renewed once it has ended', function (): void {
    $member = Member::factory()->create();
    $plan = Plan::factory()->create(['days' => 30, 'status' => 'active']);
    $current = runningSubscription($member, $plan);
    app(SubscriptionRenewalService::class)->renew($current, ['plan_id' => $plan->id, 'start_date' => '2026-12-03']);

    Carbon::setTestNow('2026-12-21 06:00:00');
    $this->artisan('gym:subscriptions')->assertSuccessful();

    expect($current->fresh()->status)->toBe(Status::Renewed)
        ->and($member->fresh()->status)->toBe(Status::Active);
});

it('queues a second renewal after the first one', function (): void {
    $member = Member::factory()->create();
    $plan = Plan::factory()->create(['days' => 30, 'status' => 'active']);
    $current = runningSubscription($member, $plan);
    $service = app(SubscriptionRenewalService::class);

    $first = $service->renew($current, ['plan_id' => $plan->id, 'start_date' => '2026-12-03'])['subscription'];
    $second = $service->renew($current, ['plan_id' => $plan->id, 'start_date' => '2026-12-03'])['subscription'];

    expect($second->start_date->toDateString())->toBe($first->end_date->copy()->addDay()->toDateString());
});

it('keeps a later requested start date', function (): void {
    $member = Member::factory()->create();
    $plan = Plan::factory()->create(['days' => 30, 'status' => 'active']);

    $new = app(SubscriptionRenewalService::class)->renew(runningSubscription($member, $plan), [
        'plan_id' => $plan->id,
        'start_date' => '2027-02-01',
    ])['subscription'];

    expect($new->start_date->toDateString())->toBe('2027-02-01');
});

it('starts a plan bought in the member portal after the current coverage', function (): void {
    $member = Member::factory()->create(['password' => 'password', 'email_verified_at' => now()]);
    $plan = Plan::factory()->create(['days' => 30, 'status' => 'active']);
    runningSubscription($member, $plan);
    $next = Plan::factory()->create(['days' => 30, 'status' => 'active']);

    $this->actingAs($member, 'member')->post(route('member.plans.select', $next))->assertRedirect();

    $bought = Subscription::query()->where('plan_id', $next->id)->sole();

    expect($bought->start_date->toDateString())->toBe('2026-12-21')
        ->and($bought->end_date->toDateString())->toBe('2027-01-20')
        ->and($bought->status)->toBe(Status::PendingPayment);
});

it('ignores cancelled and unpaid subscriptions when choosing the start date', function (string $status): void {
    $member = Member::factory()->create(['password' => 'password', 'email_verified_at' => now()]);
    $plan = Plan::factory()->create(['days' => 30, 'status' => 'active']);
    runningSubscription($member, $plan, status: $status);
    $next = Plan::factory()->create(['days' => 30, 'status' => 'active']);

    $this->actingAs($member, 'member')->post(route('member.plans.select', $next))->assertRedirect();

    expect(Subscription::query()->where('plan_id', $next->id)->sole()->start_date->toDateString())->toBe('2026-12-03');
})->with(['cancelled', 'pending_payment']);
