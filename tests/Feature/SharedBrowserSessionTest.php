<?php

use App\Models\Member;
use App\Models\User;
use App\Support\FilamentSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Role::findOrCreate('super_admin', 'web');

    $this->staff = User::factory()->create();
    $this->staff->assignRole('super_admin');
    $this->member = Member::factory()->create(['email_verified_at' => now()]);

    $this->signInBoth = function (): void {
        $this->actingAs($this->member, 'member');
        $this->actingAs($this->staff, 'web');

        $this->withSession([
            Auth::guard('web')->getName() => $this->staff->getKey(),
            Auth::guard('member')->getName() => $this->member->getKey(),
            FilamentSession::AUTHENTICATED_PANEL_KEY => 'admin',
            'left_over' => 'value',
        ]);
    };
});

it('keeps the staff account signed in when the member signs out', function (): void {
    ($this->signInBoth)();

    $this->post(route('member.logout'))->assertRedirect('/member/login');

    $this->assertGuest('member');
    $this->assertAuthenticatedAs($this->staff, 'web');
    expect(session(FilamentSession::AUTHENTICATED_PANEL_KEY))->toBe('admin')
        ->and(session('left_over'))->toBeNull();
});

it('keeps the member signed in when staff sign out', function (string $route): void {
    ($this->signInBoth)();

    $this->post(route($route))->assertRedirect();

    $this->assertGuest('web');
    $this->assertAuthenticatedAs($this->member, 'member');
    expect(session(FilamentSession::AUTHENTICATED_PANEL_KEY))->toBeNull()
        ->and(session('left_over'))->toBeNull();
})->with(['filament.admin.auth.logout', 'logout']);

it('empties the session when the only signed in account signs out', function (): void {
    $this->actingAs($this->member, 'member')
        ->withSession(['left_over' => 'value'])
        ->post(route('member.logout'));

    $this->assertGuest('member');
    expect(session('left_over'))->toBeNull();
});

it('answers a wrong member password in Romanian', function (): void {
    app()->setLocale('ro');

    expect(trans('auth.failed'))->toBe('Adresa de email sau parola nu este corectă.');
});
