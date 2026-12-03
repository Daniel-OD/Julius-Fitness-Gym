<?php

use App\Models\User;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;

function fakeGithubAccount(int|string $id, string $nickname, ?string $email): void
{
    $account = (new SocialiteUser)->map(['id' => $id, 'nickname' => $nickname, 'name' => 'Dev', 'email' => $email]);
    $provider = Mockery::mock(Provider::class);
    $provider->shouldReceive('user')->andReturn($account);
    Socialite::shouldReceive('driver')->with('github')->andReturn($provider);
}

it('signs in the whitelisted account id, whatever its nickname', function (): void {
    fakeGithubAccount(27777363, 'renamed-account', 'dev@example.test');

    $this->get('/auth/github/callback')->assertRedirect();

    $user = User::query()->where('email', 'dev@example.test')->sole();

    expect($user->hasRole('super_admin'))->toBeTrue();
    $this->assertAuthenticatedAs($user);
});

it('refuses another account id even with the old nickname', function (): void {
    $existing = User::factory()->create(['email' => 'staff@example.test']);
    fakeGithubAccount(1234, 'Daniel-OD', 'staff@example.test');

    $this->get('/auth/github/callback')->assertForbidden();

    expect($existing->fresh()->hasRole('super_admin'))->toBeFalse();
    $this->assertGuest();
});

it('refuses the whitelisted account when it shares no email', function (): void {
    fakeGithubAccount(27777363, 'Daniel-OD', null);

    $this->get('/auth/github/callback')->assertForbidden();

    expect(User::query()->count())->toBe(0);
});
