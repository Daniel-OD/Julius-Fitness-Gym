<?php

use App\Models\Member;
use App\Models\User;
use App\Support\FilamentSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertAuthenticatedAs;
use function Pest\Laravel\assertGuest;
use function Pest\Laravel\post;
use function Pest\Laravel\withSession;

uses(RefreshDatabase::class);

/**
 * One browser with a staff account and a member account signed in.
 *
 * @return array{0: User, 1: Member}
 */
function signInStaffAndMember(): array
{
    Role::findOrCreate('super_admin', 'web');

    $staff = User::factory()->create();
    $staff->assignRole('super_admin');
    $member = Member::factory()->create(['email_verified_at' => now()]);

    actingAs($member, 'member');
    actingAs($staff, 'web');

    withSession([
        Auth::guard('web')->getName() => $staff->getKey(),
        Auth::guard('member')->getName() => $member->getKey(),
        FilamentSession::AUTHENTICATED_PANEL_KEY => 'admin',
        'left_over' => 'value',
    ]);

    return [$staff, $member];
}

it('keeps the staff account signed in when the member signs out', function (): void {
    [$staff] = signInStaffAndMember();

    post(route('member.logout'))->assertRedirect('/member/login');

    assertGuest('member');
    assertAuthenticatedAs($staff, 'web');
    expect(session(FilamentSession::AUTHENTICATED_PANEL_KEY))->toBe('admin')
        ->and(session('left_over'))->toBeNull();
});

it('keeps the member signed in when staff sign out', function (string $route): void {
    [, $member] = signInStaffAndMember();

    post(route($route))->assertRedirect();

    assertGuest('web');
    assertAuthenticatedAs($member, 'member');
    expect(session(FilamentSession::AUTHENTICATED_PANEL_KEY))->toBeNull()
        ->and(session('left_over'))->toBeNull();
})->with(['filament.admin.auth.logout', 'logout']);

it('empties the session when the only signed in account signs out', function (): void {
    actingAs(Member::factory()->create(['email_verified_at' => now()]), 'member');
    withSession(['left_over' => 'value']);

    post(route('member.logout'));

    assertGuest('member');
    expect(session('left_over'))->toBeNull();
});

it('answers a wrong member password in Romanian', function (): void {
    app()->setLocale('ro');

    expect(trans('auth.failed'))->toBe('Adresa de email sau parola nu este corectă.');
});
