<?php

use App\Filament\Auth\ForcePasswordChange;
use App\Filament\Auth\Login;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

function userWithRoles(array $roles, array $attributes = []): User
{
    $user = User::factory()->create(['must_change_password' => false, ...$attributes]);

    foreach ($roles as $role) {
        $user->assignRole(Role::findOrCreate($role, 'web'));
    }

    return $user;
}

it('keeps a client out of the staff panels', function (string $url): void {
    actingAs(userWithRoles(['client']))->get($url)->assertForbidden();
})->with(['/admin/dashboard', '/admin/members', '/office']);

it('keeps panel access for staff who also hold the client role', function (string $otherRole): void {
    actingAs(userWithRoles(['client', $otherRole]))->get('/admin/dashboard')->assertSuccessful();
})->with(['super_admin', 'owner', 'manager']);

it('sends a client to the client portal after signing in', function (string $panel): void {
    $user = userWithRoles(['client']);
    Filament::setCurrentPanel($panel);

    get($panel === 'office' ? '/office/login' : '/staff/login');

    Livewire::test(Login::class)
        ->fillForm(['email' => $user->email, 'password' => 'password'])
        ->call('authenticate')
        ->assertHasNoFormErrors()
        ->assertRedirect(route('client.dashboard'));
})->with(['admin', 'office']);

it('still makes a new client change the temporary password first', function (): void {
    $user = userWithRoles(['client'], ['must_change_password' => true]);
    Filament::setCurrentPanel('admin');

    get('/staff/login');

    Livewire::test(Login::class)
        ->fillForm(['email' => $user->email, 'password' => 'password'])
        ->call('authenticate')
        ->assertRedirect(ForcePasswordChange::getUrl(panel: 'admin'));

    get(ForcePasswordChange::getUrl(panel: 'admin'))->assertSuccessful();

    Livewire::test(ForcePasswordChange::class)
        ->fillForm(['password' => 'NewSecret123', 'password_confirmation' => 'NewSecret123'])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertRedirect(route('client.dashboard'));

    expect($user->fresh()->must_change_password)->toBeFalse();

    get('/admin/dashboard')->assertForbidden();
});
