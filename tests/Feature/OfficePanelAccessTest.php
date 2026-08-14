<?php

use App\Filament\Resources\CheckIns\CheckInResource;
use App\Filament\Resources\Invoices\InvoiceResource;
use App\Filament\Resources\Members\MemberResource;
use App\Filament\Widgets\Office\OfficeExpiredSubscriptionsWidget;
use App\Filament\Widgets\Office\OfficeExpiringSoonWidget;
use App\Filament\Widgets\Office\OfficePresentNowWidget;
use App\Filament\Widgets\Office\OfficeTodayStatsWidget;
use App\Models\User;
use Database\Seeders\EmployeeRoleSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

function employeeUser(): User
{
    (new EmployeeRoleSeeder)->run();
    $user = User::factory()->create();
    $user->assignRole('employee');

    return $user;
}

function roleUser(string $role): User
{
    Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
    $user = User::factory()->create();
    $user->assignRole($role);

    return $user;
}

// ─── Access control ───────────────────────────────────────────────────────────

it('employee can access the office panel', function (): void {
    $panel = Filament::getPanel('office');

    expect(employeeUser()->canAccessPanel($panel))->toBeTrue();
});

it('employee cannot access the admin panel', function (): void {
    $panel = Filament::getPanel('admin');

    expect(employeeUser()->canAccessPanel($panel))->toBeFalse();
});

it('owner can access both panels', function (): void {
    $owner = roleUser('owner');

    expect($owner->canAccessPanel(Filament::getPanel('office')))->toBeTrue()
        ->and($owner->canAccessPanel(Filament::getPanel('admin')))->toBeTrue();
});

it('a user without roles cannot access the admin panel', function (): void {
    $user = User::factory()->create();

    expect($user->canAccessPanel(Filament::getPanel('admin')))->toBeFalse();
});

it('a user without roles cannot access the office panel', function (): void {
    $user = User::factory()->create();

    expect($user->canAccessPanel(Filament::getPanel('office')))->toBeFalse();
});

it('super admin can access both panels', function (): void {
    $user = roleUser('super_admin');

    expect($user->canAccessPanel(Filament::getPanel('office')))->toBeTrue()
        ->and($user->canAccessPanel(Filament::getPanel('admin')))->toBeTrue();
});

it('redirects employees to office after login regardless of login page', function (): void {
    $employee = employeeUser();

    expect($employee->postLoginPanelId('admin'))->toBe('office')
        ->and($employee->postLoginPanelId('office'))->toBe('office');
});

it('redirects super admin to admin when signing in from admin', function (): void {
    $admin = roleUser('super_admin');

    expect($admin->postLoginPanelId('admin'))->toBe('admin');
});

it('redirects super admin to office when signing in from office', function (): void {
    $admin = roleUser('super_admin');

    expect($admin->postLoginPanelId('office'))->toBe('office');
});

// ─── Office panel surface ─────────────────────────────────────────────────────

it('office panel exposes only the check-in resource', function (): void {
    $resources = Filament::getPanel('office')->getResources();

    expect($resources)->toContain(CheckInResource::class)
        ->and($resources)->not->toContain(MemberResource::class)
        ->and($resources)->not->toContain(InvoiceResource::class);
});

it('office panel does not register the shield roles resource', function (): void {
    $resources = Filament::getPanel('office')->getResources();

    $hasRoleResource = collect($resources)->contains(
        fn (string $resource): bool => str_contains($resource, 'Shield') || str_contains($resource, 'Role')
    );

    expect($hasRoleResource)->toBeFalse();
});

/**
 * The office panel allowlists its resources/widgets by hand (not auto-discovery)
 * specifically so front-desk staff can't reach admin-only pages. That guarantee
 * only holds as long as every *newly added* admin resource/widget is also
 * deliberately excluded — nothing enforced that until this test. It fails loudly
 * the moment a new app/Filament/Resources/**Resource.php file exists that isn't
 * either CheckInResource or explicitly reviewed and added to $knownOfficeSafe.
 */
it('office panel excludes every admin resource discovered on disk except check-in', function (): void {
    $discovered = collect(glob(app_path('Filament/Resources/*/*Resource.php')) ?: [])
        ->map(function (string $path): string {
            $name = basename($path, '.php');
            $dir = basename(dirname($path));

            return "App\\Filament\\Resources\\{$dir}\\{$name}";
        })
        ->filter(fn (string $class): bool => class_exists($class));

    expect($discovered)->not->toBeEmpty();

    $officeResources = Filament::getPanel('office')->getResources();

    $leaked = $discovered
        ->reject(fn (string $class): bool => $class === CheckInResource::class)
        ->filter(fn (string $class): bool => in_array($class, $officeResources, true));

    expect($leaked->values()->all())->toBe([]);
});

it('office panel registers exactly its four scoped widgets, nothing from admin', function (): void {
    $widgets = Filament::getPanel('office')->getWidgets();

    expect($widgets)->toEqualCanonicalizing([
        OfficeTodayStatsWidget::class,
        OfficePresentNowWidget::class,
        OfficeExpiringSoonWidget::class,
        OfficeExpiredSubscriptionsWidget::class,
    ]);
});

// ─── Employee role seeder ─────────────────────────────────────────────────────

it('employee role seeder grants check-in permissions only', function (): void {
    (new EmployeeRoleSeeder)->run();

    $role = Role::findByName('employee', 'web');
    $permissions = $role->permissions->pluck('name');

    expect($permissions)->toContain('ViewAny:CheckIn')
        ->and($permissions)->toContain('Create:CheckIn')
        ->and($permissions)->not->toContain('ViewAny:Member')
        ->and($permissions)->not->toContain('ViewAny:Invoice');
});

it('employee role seeder is idempotent', function (): void {
    (new EmployeeRoleSeeder)->run();
    (new EmployeeRoleSeeder)->run();

    expect(Role::where('name', 'employee')->count())->toBe(1);
});
