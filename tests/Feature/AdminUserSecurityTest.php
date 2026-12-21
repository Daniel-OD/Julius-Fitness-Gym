<?php

use App\Enums\Status;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertGuest;
use function Pest\Laravel\get;

uses(RefreshDatabase::class);

function panelUserManager(): User
{
    $role = Role::firstOrCreate(['name' => 'manager', 'guard_name' => 'web']);

    foreach (['ViewAny:User', 'View:User', 'Create:User', 'Update:User', 'Delete:User', 'DeleteAny:User'] as $permission) {
        $role->givePermissionTo(Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']));
    }

    $user = User::factory()->create(['must_change_password' => false, 'status' => Status::Active]);
    $user->assignRole($role);

    return $user;
}

function protectedAdmin(): User
{
    $user = adminPanelUser();
    $user->update(['status' => Status::Active]);

    return $user;
}

/**
 * Mount and run a row action the way a crafted browser request would.
 */
function forceRowAction(string $action, User $target): void
{
    Livewire::test(ListUsers::class)
        ->call('mountAction', $action, [], ['table' => true, 'recordKey' => (string) $target->getKey()])
        ->call('callMountedAction');
}

it('does not let a user manager open a super admin for editing', function (): void {
    $admin = protectedAdmin();
    actingAs(panelUserManager());

    Livewire::test(EditUser::class, ['record' => $admin->getRouteKey()])->assertForbidden();
});

it('does not let a user manager run row actions on a super admin', function (string $action): void {
    Queue::fake();
    $admin = protectedAdmin();
    $password = $admin->password;
    actingAs(panelUserManager());

    forceRowAction($action, $admin);

    $admin = User::withTrashed()->findOrFail($admin->id);

    expect($admin->trashed())->toBeFalse()
        ->and($admin->status)->toBe(Status::Active)
        ->and($admin->password)->toBe($password);

    Queue::assertNothingPushed();
})->with(['inactive', 'reset_password', 'delete']);

it('lets a user manager run the same row actions on an ordinary user', function (string $action): void {
    Queue::fake();
    $plain = User::factory()->create(['status' => Status::Active]);
    $before = $plain->only(['password', 'status', 'deleted_at']);
    actingAs(panelUserManager());

    forceRowAction($action, $plain);

    expect(User::withTrashed()->findOrFail($plain->id)->only(['password', 'status', 'deleted_at']))->not->toEqual($before);
})->with(['inactive', 'reset_password', 'delete']);

it('skips protected users in a bulk delete', function (): void {
    $admin = protectedAdmin();
    $plain = User::factory()->create();
    actingAs(panelUserManager());

    Livewire::test(ListUsers::class)->callTableBulkAction('delete', [$admin, $plain]);

    expect($admin->fresh()->trashed())->toBeFalse()
        ->and($plain->fresh()->trashed())->toBeTrue();
});

it('does not let a user manager assign the super admin role', function (): void {
    $superAdminRole = protectedAdmin()->roles->first();
    actingAs(panelUserManager());

    Livewire::test(CreateUser::class)
        ->fillForm(['role' => $superAdminRole->id])
        ->call('create')
        ->assertHasFormErrors(['role']);
});

it('lets a super admin assign the super admin role', function (): void {
    $admin = protectedAdmin();
    actingAs($admin);

    Livewire::test(CreateUser::class)
        ->fillForm(['role' => $admin->roles->first()->id])
        ->call('create')
        ->assertHasNoFormErrors(['role']);
});

it('denies every panel to a deactivated user', function (string $panel): void {
    $user = adminPanelUser();
    $user->update(['status' => Status::Inactive]);

    expect($user->canAccessPanel(Filament::getPanel($panel)))->toBeFalse()
        ->and($user->canAccessAnyFilamentPanel())->toBeFalse();
})->with(['admin', 'office']);

it('signs a deactivated user out of the other staff pages', function (): void {
    $user = adminPanelUser();
    $user->update(['status' => Status::Inactive]);
    actingAs($user);

    get(route('profile.edit'))->assertRedirect(route('filament.admin.auth.login'));

    assertGuest('web');
});
