<?php

use App\Helpers\Helpers;
use App\Models\CheckIn;
use App\Models\Member;
use App\Models\Plan;
use App\Models\Subscription;
use Carbon\Carbon;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

use function Pest\Laravel\from;
use function Pest\Laravel\get;

beforeEach(function (): void {
    $this->actingAs(frontDeskUser());
    Helpers::setTestSettingsOverride(['checkin' => ['enabled' => true, 'require_active_subscription' => false]]);
});

afterEach(function (): void {
    Helpers::setTestSettingsOverride(null);
});

function checkedInTwoHoursAgo(): Member
{
    $member = Member::factory()->create(['checkin_token' => Str::random(32)]);
    Subscription::factory()->create([
        'member_id' => $member->id,
        'plan_id' => Plan::factory()->create()->id,
        'start_date' => Carbon::today()->subDays(5)->toDateString(),
        'end_date' => Carbon::today()->addDays(25)->toDateString(),
        'status' => 'ongoing',
    ]);
    RateLimiter::clear("checkin:{$member->id}");

    get("/checkin/{$member->checkin_token}")->assertOk();
    CheckIn::query()->update(['checked_in_at' => now()->subHours(2)]);
    RateLimiter::clear("checkin:{$member->id}");

    return $member;
}

it('shows a confirmation after phone checkout without sending the phone back to the scan link', function (): void {
    $member = checkedInTwoHoursAgo();
    $scan = url("/checkin/{$member->checkin_token}");

    from($scan)->post("{$scan}/checkout")
        ->assertOk()
        ->assertSee(__('app.checkin.checkout_success', ['name' => $member->name]));

    expect(CheckIn::query()->count())->toBe(1)
        ->and(CheckIn::query()->whereNull('checked_out_at')->count())->toBe(0);
});

it('does not send a repeated checkout back to the scan link either', function (): void {
    $member = checkedInTwoHoursAgo();
    $scan = url("/checkin/{$member->checkin_token}");

    from($scan)->post("{$scan}/checkout")->assertOk();
    from($scan)->post("{$scan}/checkout")
        ->assertNotFound()
        ->assertSee(__('app.checkin.no_open_checkin'));

    expect(CheckIn::query()->count())->toBe(1);
});
