<?php

use App\Enums\Status;
use App\Helpers\Helpers;
use App\Models\CheckIn;
use App\Models\Invoice;
use App\Models\InvoiceTransaction;
use App\Models\Member;
use App\Models\Plan;
use App\Models\Subscription;
use App\Services\Members\MemberPlanSelectionService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

use function Pest\Laravel\artisan;
use function Pest\Laravel\getJson;

beforeEach(function (): void {
    $this->actingAs(frontDeskUser());
    Queue::fake();
    request()->setLaravelSession(app('session.store'));
    Helpers::setTestSettingsOverride([
        'checkin' => ['enabled' => true, 'require_active_subscription' => false],
        'charges' => ['taxes' => 0],
        'subscriptions' => ['expiring_days' => 7],
    ]);
});

afterEach(function (): void {
    Helpers::setTestSettingsOverride(null);
});

function unpaidMember(): Member
{
    $member = Member::factory()->create(['checkin_token' => Str::random(32)]);
    RateLimiter::clear("checkin:{$member->id}");

    return $member;
}

function chooseOnline(Member $member, float $amount = 150, int $days = 30): Subscription
{
    $plan = Plan::factory()->create(['amount' => $amount, 'days' => $days, 'status' => 'active']);

    return app(MemberPlanSelectionService::class)->select($member, $plan);
}

function payAtReception(Subscription $subscription, float $amount): void
{
    InvoiceTransaction::create([
        'invoice_id' => Invoice::query()->where('subscription_id', $subscription->id)->value('id'),
        'type' => 'payment',
        'amount' => $amount,
        'occurred_at' => now(),
        'payment_method' => 'cash',
    ]);
}

it('refuses entry while the subscription chosen online is unpaid', function (): void {
    $member = unpaidMember();
    chooseOnline($member);

    getJson("/checkin/{$member->checkin_token}")
        ->assertUnprocessable()
        ->assertJsonPath('status', 'blocked');

    expect(CheckIn::query()->whereNull('checked_out_at')->count())->toBe(0);
});

it('does not turn an expired unpaid choice into a grace entry', function (): void {
    $member = unpaidMember();
    $subscription = chooseOnline($member);

    Carbon::setTestNow(now()->addDays(45));
    artisan('gym:subscriptions')->assertSuccessful();

    getJson("/checkin/{$member->checkin_token}")->assertJsonPath('status', 'blocked');
    expect($subscription->fresh()->status)->toBe(Status::PendingPayment);
});

it('is not activated by the daily command without payment', function (int $days, int $daysLater): void {
    $subscription = chooseOnline(unpaidMember(), days: $days);

    Carbon::setTestNow(now()->addDays($daysLater));
    artisan('gym:subscriptions')->assertSuccessful();

    expect($subscription->fresh()->status)->toBe(Status::PendingPayment);
})->with(['long plan' => [30, 1], 'inside expiring window' => [5, 1], 'before start' => [30, -3]]);

it('stays pending and refuses entry after a partial payment', function (): void {
    $member = unpaidMember();
    $subscription = chooseOnline($member);

    payAtReception($subscription, 100);

    expect($subscription->fresh()->status)->toBe(Status::PendingPayment);
    getJson("/checkin/{$member->checkin_token}")->assertJsonPath('status', 'blocked');
});

it('activates and allows entry once paid in full', function (int $days, Status $expected): void {
    $member = unpaidMember();
    $subscription = chooseOnline($member, days: $days);

    payAtReception($subscription, 100);
    payAtReception($subscription, 50);

    expect($subscription->fresh()->status)->toBe($expected)
        ->and($member->fresh()->status)->toBe(Status::Active);
    getJson("/checkin/{$member->checkin_token}")->assertOk()->assertJsonPath('status', 'success');
})->with(['long plan' => [30, Status::Ongoing], 'short plan' => [5, Status::Expiring]]);

it('activates a free plan immediately because nothing is owed', function (): void {
    expect(chooseOnline(unpaidMember(), amount: 0)->fresh()->status)->toBe(Status::Ongoing);
});

it('does not activate when the unpaid invoice is cancelled', function (): void {
    $subscription = chooseOnline(unpaidMember());

    Invoice::query()->where('subscription_id', $subscription->id)->firstOrFail()->update(['status' => 'cancelled']);

    expect($subscription->fresh()->status)->toBe(Status::PendingPayment);
});
