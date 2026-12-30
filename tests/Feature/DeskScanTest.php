<?php

use App\Helpers\Helpers;
use App\Models\CheckIn;
use App\Models\Member;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Services\CheckIns\CheckInCodeService;
use Carbon\Carbon;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Laravel\postJson;

beforeEach(function (): void {
    Helpers::setTestSettingsOverride(['checkin' => ['enabled' => true, 'require_active_subscription' => false]]);
    $this->travelTo(Carbon::parse('2026-03-10 10:00:05'));
});

afterEach(function (): void {
    Helpers::setTestSettingsOverride(null);
});

function deskMember(): Member
{
    $member = Member::factory()->create(['name' => 'Ana Popescu']);
    Subscription::factory()->create([
        'member_id' => $member->id,
        'plan_id' => Plan::factory()->create()->id,
        'start_date' => '2026-03-01',
        'end_date' => '2026-03-31',
        'status' => 'ongoing',
    ]);

    return $member;
}

it('records entry then exit from a signed-in reception page', function (): void {
    actingAs(frontDeskUser());
    $member = deskMember();
    $codes = app(CheckInCodeService::class);

    postJson('/reception/desk-scan', ['code' => $codes->issue($member)])
        ->assertOk()
        ->assertJson(['color' => 'green', 'accepted' => true, 'name' => 'Ana Popescu']);

    $this->travel(40)->minutes();

    postJson('/reception/desk-scan', ['code' => $codes->issue($member)])->assertJson(['accepted' => true]);

    expect(CheckIn::query()->sole()->checked_out_at)->not->toBeNull();
});

it('accepts a printed code, which staff can see being used', function (): void {
    actingAs(frontDeskUser());
    $member = deskMember();

    postJson('/reception/desk-scan', ['code' => route('checkin.scan', ['qrToken' => $member->checkin_token])])
        ->assertJson(['accepted' => true]);
});

it('refuses an unknown code', function (): void {
    actingAs(frontDeskUser());

    postJson('/reception/desk-scan', ['code' => 'JG-999-1-0000000000000000'])
        ->assertJson(['color' => 'red', 'accepted' => false, 'name' => null]);
});

it('records nothing for guests or staff without the check-in right', function (): void {
    $code = app(CheckInCodeService::class)->issue(deskMember());

    postJson('/reception/desk-scan', ['code' => $code])->assertUnauthorized();
    actingAs(User::factory()->create())->postJson('/reception/desk-scan', ['code' => $code])->assertForbidden();

    expect(CheckIn::query()->count())->toBe(0);
});

it('listens for the reader on the office pages', function (): void {
    actingAs(frontDeskUser());

    get('/office')->assertOk()->assertSee('id="desk-scanner"', false);
});
