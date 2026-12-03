<?php

use App\Filament\Resources\Members\MemberResource;
use App\Filament\Resources\Roles\Pages\CreateRole;
use App\Filament\Resources\Roles\Pages\EditRole;
use App\Filament\Resources\Roles\RoleResource;
use App\Models\User;
use BezhanSalleh\FilamentShield\Resources\Roles\RoleResource as ShieldRoleResource;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

/**
 * @return array{0: User, 1: Role}
 */
function roleEditor(): array
{
    $role = Role::firstOrCreate(['name' => 'role_editor', 'guard_name' => 'web']);

    foreach (['ViewAny:Role', 'View:Role', 'Create:Role', 'Update:Role', 'Delete:Role', 'ViewAny:Member'] as $permission) {
        $role->givePermissionTo(Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']));
    }

    Permission::firstOrCreate(['name' => 'Delete:Member', 'guard_name' => 'web']);

    $user = User::factory()->create(['must_change_password' => false]);
    $user->assignRole($role);

    return [$user, $role];
}

beforeEach(function (): void {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

it('replaces the unrestricted shield role resource', function (): void {
    expect(Filament::getPanel('admin')->getResources())
        ->toContain(RoleResource::class)
        ->not->toContain(ShieldRoleResource::class);
});

it('does not let a role editor grant their own role a permission they lack', function (): void {
    [$user, $role] = roleEditor();

    Livewire::actingAs($user)
        ->test(EditRole::class, ['record' => $role->getKey()])
        ->set('data.'.MemberResource::class, ['ViewAny:Member', 'Delete:Member'])
        ->call('save')
        ->assertForbidden();

    expect($role->fresh()->permissions->pluck('name'))->not->toContain('Delete:Member');
});

it('does not let a role editor claim a reserved role name', function (string $name): void {
    [$user, $role] = roleEditor();

    Livewire::actingAs($user)
        ->test(EditRole::class, ['record' => $role->getKey()])
        ->set('data.name', $name)
        ->call('save')
        ->assertForbidden();

    Livewire::actingAs($user)
        ->test(CreateRole::class)
        ->fillForm(['name' => $name])
        ->call('create')
        ->assertForbidden();

    expect(Role::query()->where('name', $name)->exists())->toBeFalse();
})->with(['super_admin', 'owner']);

it('keeps roles that outrank the editor out of reach', function (): void {
    [$user] = roleEditor();
    $stronger = Role::create(['name' => 'stronger', 'guard_name' => 'web']);
    $stronger->givePermissionTo('Delete:Member');

    actingAs($user);

    get(RoleResource::getUrl('edit', ['record' => $stronger]))->assertForbidden();
    expect($user->can('delete', $stronger))->toBeFalse();
});

it('still lets a role editor manage roles within their own rights', function (): void {
    [$user] = roleEditor();
    $weaker = Role::create(['name' => 'weaker', 'guard_name' => 'web']);

    Livewire::actingAs($user)
        ->test(EditRole::class, ['record' => $weaker->getKey()])
        ->set('data.name', 'weaker_renamed')
        ->call('save')
        ->assertHasNoFormErrors();

    expect($weaker->fresh()->name)->toBe('weaker_renamed');
});
