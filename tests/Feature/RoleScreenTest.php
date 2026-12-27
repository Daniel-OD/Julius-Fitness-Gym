<?php

use App\Filament\Resources\Roles\Pages\CreateRole;
use App\Filament\Resources\Roles\Pages\EditRole;
use App\Filament\Resources\Roles\RoleResource;
use App\Models\User;
use App\Support\Roles\RoleAccess;
use Database\Seeders\EmployeeRoleSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

uses(RefreshDatabase::class);

function screenRole(string $name, array $permissions): Role
{
    $role = Role::findOrCreate($name, 'web');
    $role->syncPermissions(array_map(fn (string $permission) => Permission::findOrCreate($permission, 'web'), $permissions));

    return $role;
}

function screenPermissions(Role $role): array
{
    return $role->fresh()->permissions->pluck('name')->sort()->values()->all();
}

beforeEach(function (): void {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    Role::findOrCreate('super_admin', 'web');
    actingAs(User::factory()->create()->assignRole('super_admin'));
});

it('replaces the Shield role screen', function (): void {
    expect(Filament::getPanel('admin')->getResources())
        ->toContain(RoleResource::class)
        ->not->toContain(BezhanSalleh\FilamentShield\Resources\Roles\RoleResource::class);

    get(RoleResource::getUrl('index'))->assertOk();
});

it('keeps every permission when a role is saved without changes', function (): void {
    // Partial and unrelated permissions must survive untouched.
    $permissions = ['Create:Member', 'DeleteAny:Invoice', 'Replicate:Plan', 'View:Service', 'View:Settings', 'View:FinancialMetricsWidget'];
    $role = screenRole('manager', $permissions);

    Livewire::test(EditRole::class, ['record' => $role->getKey()])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(screenPermissions($role))->toBe(collect($permissions)->sort()->values()->all());
});

it('changes only the area that was changed', function (): void {
    $role = screenRole('manager', ['Create:Member', 'View:Settings']);

    Livewire::test(EditRole::class, ['record' => $role->getKey()])
        ->fillForm(['access.expenses.level' => RoleAccess::VIEW])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(screenPermissions($role))->toBe(['Create:Member', 'View:Expense', 'View:Settings', 'ViewAny:Expense']);
});

it('removes delete rights together with access', function (): void {
    $role = screenRole('manager', ['ViewAny:Member', 'View:Member', 'Delete:Member', 'ForceDelete:Member']);

    Livewire::test(EditRole::class, ['record' => $role->getKey()])
        ->fillForm(['access.members.level' => RoleAccess::NONE])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(screenPermissions($role))->toBe([]);
});

it('shows employees only the reception choice and leaves their rights alone', function (): void {
    (new EmployeeRoleSeeder)->run();
    $role = Role::findByName('employee', 'web');
    $before = screenPermissions($role);

    Livewire::test(EditRole::class, ['record' => $role->getKey()])
        ->assertFormFieldIsVisible('access.reception.level')
        ->assertFormFieldIsHidden('access.members.level')
        ->assertFormFieldIsHidden('name')
        ->call('save')
        ->assertHasNoFormErrors();

    expect(screenPermissions($role))->toBe($before)
        ->and($role->fresh()->name)->toBe('employee');
});

it('creates a role from the simple choices', function (): void {
    Livewire::test(CreateRole::class)
        ->fillForm([
            'name' => 'antrenor',
            'access.members.level' => RoleAccess::EDIT,
            'access.members.delete' => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(screenPermissions(Role::findByName('antrenor', 'web')))->toBe([
        'Create:Member', 'Delete:Member', 'DeleteAny:Member', 'Restore:Member', 'RestoreAny:Member',
        'Update:Member', 'View:Member', 'ViewAny:Member',
    ]);
});
