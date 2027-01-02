<?php

use App\Filament\Auth\Login;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Models\User;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

beforeEach(function (): void {
    config(['auth.staff_two_step_required' => true]);
});

function staffWithCodeApp(User $user): string
{
    $secret = AppAuthentication::make()->generateSecret();
    $user->saveAppAuthenticationSecret($secret);
    $user->saveAppAuthenticationRecoveryCodes([Hash::make('rezerva-unu')]);

    return $secret;
}

it('sends staff without a code app to set one up', function (): void {
    $this->actingAs(adminPanelUser())->get('/admin/members')
        ->assertRedirect('/admin/multi-factor-authentication/set-up');

    $this->get('/admin/multi-factor-authentication/set-up')->assertOk();
});

it('sends front-desk staff to set one up too', function (): void {
    $this->actingAs(frontDeskUser())->get('/office')
        ->assertRedirect('/office/multi-factor-authentication/set-up');
});

it('opens the panel once the code app is set up', function (): void {
    $admin = adminPanelUser();
    staffWithCodeApp($admin);

    $this->actingAs($admin)->get('/admin/members')->assertOk();
    $this->get('/admin/profile')->assertOk()->assertSee(__('app.two_step.title'));
});

it('asks for a temporary password to be changed first', function (): void {
    $admin = adminPanelUser();
    $admin->forceFill(['must_change_password' => true])->save();

    $this->actingAs($admin)->get('/admin/force-password-change')->assertOk();
});

it('does not sign staff in with the password alone', function (): void {
    $admin = adminPanelUser();
    $secret = staffWithCodeApp($admin);

    $this->get('/staff/login');

    $login = Livewire::test(Login::class)
        ->fillForm(['email' => $admin->email, 'password' => 'password'])
        ->call('authenticate');
    $this->assertGuest();

    $login->fillForm(['app' => ['code' => '000000']], 'multiFactorChallengeForm')->call('authenticate');
    $this->assertGuest();

    $login->fillForm(['app' => ['code' => AppAuthentication::make()->getCurrentCode($admin, $secret)]], 'multiFactorChallengeForm')
        ->call('authenticate');
    $this->assertAuthenticatedAs($admin);
});

it('asks for the code when signing in to the API', function (): void {
    $admin = adminPanelUser();
    $secret = staffWithCodeApp($admin);
    $login = ['email' => $admin->email, 'password' => 'password'];

    $this->postJson('/api/v1/auth/login', $login)->assertJsonValidationErrorFor('code');
    $this->postJson('/api/v1/auth/login', [...$login, 'code' => '000000'])->assertJsonValidationErrorFor('code');
    $this->postJson('/api/v1/auth/login', [...$login, 'code' => AppAuthentication::make()->getCurrentCode($admin, $secret)])->assertOk();
    $this->postJson('/api/v1/auth/login', [...$login, 'code' => 'rezerva-unu'])->assertOk();
    $this->postJson('/api/v1/auth/login', [...$login, 'code' => 'rezerva-unu'])->assertJsonValidationErrorFor('code');
});

it('keeps the secret encrypted and out of responses', function (): void {
    $admin = adminPanelUser();
    $secret = staffWithCodeApp($admin);

    expect($admin->getRawOriginal('app_authentication_secret'))->not->toContain($secret)
        ->and($admin->toArray())->not->toHaveKeys(['app_authentication_secret', 'app_authentication_recovery_codes']);
});

it('lets an administrator reset a colleague, but not themselves', function (): void {
    $admin = adminPanelUser();
    $colleague = User::factory()->create();
    staffWithCodeApp($admin);
    staffWithCodeApp($colleague);
    $this->actingAs($admin);

    Livewire::test(EditUser::class, ['record' => $admin->getRouteKey()])->assertActionHidden('reset_two_step');
    Livewire::test(EditUser::class, ['record' => $colleague->getRouteKey()])->callAction('reset_two_step')->assertNotified();

    expect($colleague->refresh()->hasTwoStepSignIn())->toBeFalse();
});

it('can be reset from the server', function (): void {
    $admin = adminPanelUser();
    staffWithCodeApp($admin);

    $this->artisan('user:reset-two-step', ['email' => $admin->email])->assertSuccessful();
    $this->artisan('user:reset-two-step', ['email' => 'nimeni@example.com'])->assertFailed();

    expect($admin->refresh()->hasTwoStepSignIn())->toBeFalse();
});
