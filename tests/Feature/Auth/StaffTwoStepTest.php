<?php

use App\Filament\Auth\Login;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\Member;
use App\Models\User;
use App\Services\Auth\TwoStepAdministration;
use Filament\Actions\Testing\TestAction;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthentication;
use Filament\Auth\MultiFactor\Pages\SetUpRequiredMultiFactorAuthentication;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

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

it('explains the setup for iPhone and Android', function (): void {
    $this->actingAs(adminPanelUser());

    Livewire::test(SetUpRequiredMultiFactorAuthentication::class)
        ->mountAction(TestAction::make('setUpAppAuthentication')->schemaComponent(schema: 'content'))
        ->assertMountedActionModalSee(__('app.two_step.help.iphone.title'))
        ->assertMountedActionModalSee(__('app.two_step.help.android.title'));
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
    $colleague = frontDeskUser();
    staffWithCodeApp($admin);
    staffWithCodeApp($colleague);
    $this->actingAs($admin);

    Livewire::test(EditUser::class, ['record' => $admin->getRouteKey()])->assertActionHidden('reset_two_step');

    Livewire::test(EditUser::class, ['record' => $colleague->getRouteKey()])
        ->callAction('reset_two_step', ['password' => 'gresita'])->assertHasActionErrors(['password']);
    expect($colleague->refresh()->hasTwoStepSignIn())->toBeTrue();

    Livewire::test(EditUser::class, ['record' => $colleague->getRouteKey()])
        ->callAction('reset_two_step', ['password' => 'password'])->assertHasNoActionErrors()->assertNotified();
    expect($colleague->refresh()->hasTwoStepSignIn())->toBeFalse()
        ->and($colleague->two_step_changed_by)->toBe($admin->name);
});

it('signs the colleague out everywhere on a reset, and nobody else', function (): void {
    config(['session.driver' => 'database']);
    $admin = adminPanelUser();
    $colleague = frontDeskUser();
    staffWithCodeApp($colleague);
    $colleague->createToken('telefon');
    $session = fn (string $id, int $userId, string $guard): array => [
        'id' => $id, 'user_id' => $userId, 'last_activity' => time(),
        'payload' => base64_encode(serialize(["login_{$guard}_abc" => $userId])),
    ];
    DB::table('sessions')->insert([
        $session('coleg', $colleague->id, 'web'),
        $session('membru', $colleague->id, 'member'),
        $session('admin', $admin->id, 'web'),
    ]);

    app(TwoStepAdministration::class)->reset($colleague, $admin);

    expect(DB::table('sessions')->pluck('id')->sort()->values()->all())->toBe(['admin', 'membru'])
        ->and($colleague->tokens()->count())->toBe(0);
});

it('lets an administrator turn it off for a while and on again', function (): void {
    $admin = adminPanelUser();
    $colleague = frontDeskUser();
    staffWithCodeApp($colleague);
    $this->actingAs($admin);

    Livewire::test(EditUser::class, ['record' => $colleague->getRouteKey()])
        ->assertActionHidden('enable_two_step')
        ->callAction('disable_two_step', ['for' => '7', 'password' => 'password'])
        ->assertHasNoActionErrors();

    $this->actingAs($colleague->refresh())->get('/office')->assertOk();

    $this->travel(8)->days();
    $this->get('/office')->assertRedirect('/office/multi-factor-authentication/set-up');
    $this->travelBack();

    $this->actingAs($admin);
    Filament::setCurrentPanel('admin');
    Livewire::test(EditUser::class, ['record' => $colleague->getRouteKey()])
        ->callAction('enable_two_step', ['password' => 'password'])
        ->assertHasNoActionErrors();

    expect($colleague->refresh()->isTwoStepExempt())->toBeFalse();
});

it('shows the state in the list and hides the actions from employees', function (): void {
    $admin = adminPanelUser();
    $colleague = frontDeskUser();
    staffWithCodeApp($colleague);

    $this->actingAs($admin);
    Livewire::test(ListUsers::class)
        ->assertTableColumnStateSet('two_step', __('app.two_step.on'), $colleague)
        ->assertTableColumnStateSet('two_step', __('app.two_step.not_set_up'), $admin);

    $manager = User::factory()->create(['must_change_password' => false]);
    $role = Role::create(['name' => 'manager', 'guard_name' => 'web']);
    foreach (['ViewAny:User', 'View:User', 'Update:User'] as $permission) {
        $role->givePermissionTo(Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']));
    }
    $manager->assignRole($role);
    $plain = User::factory()->create();

    $this->actingAs($manager);
    Livewire::test(EditUser::class, ['record' => $plain->getRouteKey()])->assertActionHidden('sign_out_two_step');
});

it('leaves members out of it', function (): void {
    $member = Member::factory()->create(['email_verified_at' => now()]);

    expect($member)->not->toBeInstanceOf(HasAppAuthentication::class);
});

it('can be reset from the server', function (): void {
    $admin = adminPanelUser();
    staffWithCodeApp($admin);

    $this->artisan('user:reset-two-step', ['email' => $admin->email])->assertSuccessful();
    $this->artisan('user:reset-two-step', ['email' => 'nimeni@example.com'])->assertFailed();

    expect($admin->refresh()->hasTwoStepSignIn())->toBeFalse();
});
