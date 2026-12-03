<?php

use App\Filament\Auth\Login;
use App\Filament\Pages\LeaveCalendar;
use App\Filament\Pages\Settings;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

function userWithRoleNamed(string $role, string ...$permissions): User
{
    $model = Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);

    foreach ($permissions as $permission) {
        $model->givePermissionTo(Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']));
    }

    $user = User::factory()->create(['must_change_password' => false]);
    $user->assignRole($model);

    return $user;
}

it('keeps portal clients out of every staff panel page', function (string $url): void {
    actingAs(userWithRoleNamed('client'))->get($url)->assertForbidden();
})->with(['/admin', '/admin/dashboard', '/admin/settings', '/admin/leave-calendar', '/office']);

it('still signs a client in and sends them to the client portal', function (): void {
    $client = userWithRoleNamed('client');

    get('/staff/login');

    Livewire::test(Login::class)
        ->fillForm(['email' => $client->email, 'password' => 'password'])
        ->call('authenticate')
        ->assertHasNoFormErrors()
        ->assertRedirect(route('client.dashboard'));
});

it('keeps panel access for staff who also hold the client role', function (): void {
    $user = userWithRoleNamed('instructor');
    $user->assignRole(Role::firstOrCreate(['name' => 'client', 'guard_name' => 'web']));

    expect($user->fresh()->canAccessPanel(Filament::getPanel('admin')))->toBeTrue();
});

it('hides settings and the leave calendar from staff without permission', function (): void {
    $staff = userWithRoleNamed('instructor');

    actingAs($staff)->get('/admin/settings')->assertForbidden();
    actingAs($staff)->get('/admin/leave-calendar')->assertForbidden();
    Livewire::actingAs($staff)->test(Settings::class)->assertForbidden();
});

it('opens settings and the leave calendar to permitted staff', function (): void {
    actingAs(userWithRoleNamed('manager', 'View:Settings', 'ViewAny:Leave'));

    expect(Settings::canAccess())->toBeTrue()
        ->and(LeaveCalendar::canAccess())->toBeTrue();
});
