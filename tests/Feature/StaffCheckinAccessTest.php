<?php

use App\Models\Attendance;
use App\Models\StaffProfile;
use App\Models\User;

it('sends an anonymous visitor to the staff login without recording anything', function (): void {
    $token = StaffProfile::factory()->create()->attendance_token;

    $this->get(route('staff.checkin.scan', $token))->assertRedirect(route('filament.admin.auth.login'));
    $this->post(route('staff.checkin.store', $token))->assertRedirect(route('filament.admin.auth.login'));
    $this->post(route('staff.checkin.checkout', $token))->assertRedirect(route('filament.admin.auth.login'));

    expect(Attendance::query()->count())->toBe(0)
        ->and(session('url.intended'))->not->toBeNull();
});

it('records nothing on GET and checks the signed-in owner in on POST', function (): void {
    $profile = StaffProfile::factory()->create();
    $token = $profile->attendance_token;

    $this->actingAs($profile->user)
        ->get(route('staff.checkin.scan', $token))
        ->assertOk()
        ->assertSee(route('staff.checkin.store', $token), false);

    expect(Attendance::query()->count())->toBe(0);

    $this->post(route('staff.checkin.store', $token))->assertOk();

    expect(Attendance::query()->sole()->check_in)->not->toBeNull();

    $this->get(route('staff.checkin.scan', $token))
        ->assertOk()
        ->assertSee(route('staff.checkin.checkout', $token), false);

    $this->post(route('staff.checkin.checkout', $token))->assertOk();

    expect(Attendance::query()->sole()->check_out)->not->toBeNull();
});

it('refuses another signed-in account and hides the owner', function (string $method, string $route): void {
    $profile = StaffProfile::factory()->for(User::factory()->state(['name' => 'Hidden Owner']))->create();

    $this->actingAs(User::factory()->create())
        ->{$method}(route($route, $profile->attendance_token))
        ->assertForbidden()
        ->assertDontSee('Hidden Owner');

    expect(Attendance::query()->count())->toBe(0);
})->with([
    ['get', 'staff.checkin.scan'],
    ['post', 'staff.checkin.store'],
    ['post', 'staff.checkin.checkout'],
]);

it('answers 404 for an unknown code', function (): void {
    $this->actingAs(User::factory()->create())
        ->get(route('staff.checkin.scan', 'unknown-token'))
        ->assertNotFound();
});
