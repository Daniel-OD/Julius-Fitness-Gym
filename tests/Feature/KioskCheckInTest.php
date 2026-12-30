<?php

use App\Helpers\Helpers;
use App\Models\CheckIn;
use App\Models\Member;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Services\CheckIns\CheckInCodeService;
use App\Services\CheckIns\KioskDevice;
use Carbon\Carbon;
use Database\Seeders\EmployeeRoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertGuest;
use function Pest\Laravel\get;
use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;
use function Pest\Laravel\withCookie;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Storage::fake('local');
    kioskSettings();
    $this->travelTo(Carbon::parse('2026-03-10 10:00:05'));
});

afterEach(function (): void {
    Helpers::setTestSettingsOverride(null);
});

/** @param array<string, mixed> $checkin */
function kioskSettings(array $checkin = []): void
{
    Helpers::setTestSettingsOverride(['checkin' => $checkin + ['enabled' => true, 'require_active_subscription' => false]]);
}

function kioskMember(): Member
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

function scanAtKiosk(string $code): TestResponse
{
    $secret = app(KioskDevice::class)->activate();

    return withCookie(KioskDevice::COOKIE, $secret)->withCredentials()->postJson('/kiosk/scan', ['code' => $code]);
}

function liveCode(Member $member): string
{
    return app(CheckInCodeService::class)->issue($member);
}

it('records the entry on the first scan and the exit on the next, showing only a first name', function (): void {
    $member = kioskMember();

    scanAtKiosk(liveCode($member))
        ->assertOk()
        ->assertExactJson(['color' => 'green', 'message' => __('app.kiosk.success', ['name' => 'Ana']), 'photo' => null]);

    $this->travel(40)->minutes();

    scanAtKiosk(liveCode($member))->assertJsonPath('message', __('app.kiosk.checkout', ['name' => 'Ana']));

    expect(CheckIn::query()->sole()->checked_out_at)->not->toBeNull();
});

it('ignores a second scan made right after the entry', function (): void {
    $member = kioskMember();
    scanAtKiosk(liveCode($member));
    $this->travel(1)->minutes();

    scanAtKiosk(liveCode($member))->assertJsonPath('color', 'yellow');

    expect(CheckIn::query()->sole()->checked_out_at)->toBeNull();
});

it('does not record a new entry right after the exit', function (): void {
    $member = kioskMember();
    scanAtKiosk(liveCode($member));
    $this->travel(40)->minutes();
    scanAtKiosk(liveCode($member));
    $this->travel(1)->minutes();

    scanAtKiosk(liveCode($member))->assertJsonPath('color', 'yellow');

    expect(CheckIn::query()->count())->toBe(1);
});

it('treats a scan as a new entry when the last exit was forgotten', function (): void {
    $member = kioskMember();
    scanAtKiosk(liveCode($member));
    $this->travel(1)->days();

    scanAtKiosk(liveCode($member))->assertJsonPath('message', __('app.kiosk.success', ['name' => 'Ana']));

    expect(CheckIn::query()->count())->toBe(2)
        ->and(CheckIn::query()->whereNull('checked_out_at')->count())->toBe(1);
});

it('records only entries when exit scanning is turned off', function (): void {
    kioskSettings(['kiosk_checkout' => false]);
    $member = kioskMember();
    scanAtKiosk(liveCode($member));
    $this->travel(40)->minutes();

    scanAtKiosk(liveCode($member))->assertJsonPath('message', __('app.kiosk.already', ['name' => 'Ana']));

    expect(CheckIn::query()->sole()->checked_out_at)->toBeNull();
});

it('accepts a code from the period before and refuses an older one', function (): void {
    $member = kioskMember();
    $old = liveCode($member);
    $this->travel(30)->seconds();

    scanAtKiosk($old)->assertJsonPath('color', 'green');

    $this->travel(1)->days();
    $screenshot = liveCode($member);
    $this->travel(61)->seconds();

    scanAtKiosk($screenshot)->assertJsonPath('message', __('app.checkin.code_expired'));
    expect(CheckIn::query()->count())->toBe(1);
});

it('takes each code once', function (): void {
    $code = liveCode(kioskMember());
    scanAtKiosk($code)->assertJsonPath('color', 'green');

    scanAtKiosk($code)->assertJsonPath('message', __('app.checkin.code_used'));
});

it('refuses a forged code', function (): void {
    $member = kioskMember();
    $other = kioskMember();
    $forged = str_replace("JG-{$other->id}-", "JG-{$member->id}-", liveCode($other));

    scanAtKiosk($forged)->assertJsonPath('message', __('app.checkin.code_invalid'));

    expect(CheckIn::query()->count())->toBe(0);
});

it('accepts a fixed code only when the setting allows it', function (): void {
    $member = kioskMember();
    $fixed = route('checkin.scan', ['qrToken' => $member->checkin_token]);

    scanAtKiosk($fixed)->assertJsonPath('message', __('app.kiosk.fixed_code'));
    expect(CheckIn::query()->count())->toBe(0);

    kioskSettings(['kiosk_static_codes' => true]);

    scanAtKiosk($fixed)->assertJsonPath('color', 'green');
});

it('refuses scans from a device that was not activated or has been replaced', function (): void {
    $code = liveCode(kioskMember());
    postJson('/kiosk/scan', ['code' => $code])->assertForbidden();

    $first = app(KioskDevice::class)->activate();
    app(KioskDevice::class)->activate();

    withCookie(KioskDevice::COOKIE, $first)->withCredentials()->postJson('/kiosk/scan', ['code' => $code])->assertForbidden();
    get('/kiosk')->assertOk()->assertSee(__('app.kiosk.inactive'));
});

it('lets staff activate a device and signs them out of it', function (): void {
    (new EmployeeRoleSeeder)->run();
    $employee = User::factory()->create();
    $employee->assignRole('employee');

    actingAs($employee)->get('/reception/kiosk')->assertOk();
    actingAs($employee)->post('/reception/kiosk')
        ->assertRedirect(route('kiosk.show'))
        ->assertCookie(KioskDevice::COOKIE);

    assertGuest('web');
    expect(app(KioskDevice::class)->isActivated())->toBeTrue();
});

it('does not let outsiders activate a device', function (): void {
    actingAs(User::factory()->create())->post('/reception/kiosk')->assertForbidden();

    expect(app(KioskDevice::class)->isActivated())->toBeFalse();
});

it('records nothing when a member opens their own check-in link', function (): void {
    $member = kioskMember();

    get("/checkin/{$member->checkin_token}")->assertForbidden()->assertSee(__('app.checkin.show_at_gym'));
    getJson("/checkin/{$member->checkin_token}")->assertForbidden();
    actingAs($member, 'member')->get("/checkin/{$member->checkin_token}")->assertForbidden();
    postJson("/checkin/{$member->checkin_token}/checkout")->assertForbidden();

    expect(CheckIn::query()->count())->toBe(0);
});

it('lets reception scan the changing code', function (): void {
    (new EmployeeRoleSeeder)->run();
    $employee = User::factory()->create();
    $employee->assignRole('employee');
    $member = kioskMember();

    actingAs($employee)->postJson('/reception/scan', ['code' => liveCode($member)])
        ->assertOk()
        ->assertJsonPath('result', 'success');
});

it('gives the signed-in member a fresh code', function (): void {
    $member = kioskMember();
    $member->forceFill(['email_verified_at' => now()])->save();

    actingAs($member, 'member')->getJson('/member/qr/live')
        ->assertOk()
        ->assertJsonPath('expires_in', 25)
        ->assertJsonStructure(['svg', 'expires_in']);
});
