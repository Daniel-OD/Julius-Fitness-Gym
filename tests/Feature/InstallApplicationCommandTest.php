<?php

use App\Models\FoodItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\artisan;

uses(RefreshDatabase::class);

/*
 * app:install writes to the real base_path('.env'). Snapshot it before each
 * test and restore it after so running the suite never mutates the working
 * environment's database connection or app settings.
 */
beforeEach(function (): void {
    $env = base_path('.env');

    if (File::exists($env)) {
        File::copy($env, $env.'.testbak');
    }
});

afterEach(function (): void {
    $env = base_path('.env');
    $backup = $env.'.testbak';

    if (File::exists($backup)) {
        File::move($backup, $env);
    }
});

it('creates admin user and credentials file', function (): void {
    artisan('app:install', [
        '--email' => 'installer@test.local',
        '--password' => 'secret-pass-99',
        '--no-interaction' => true,
    ])->assertSuccessful();

    $user = User::query()->where('email', 'installer@test.local')->first();

    expect($user)->not->toBeNull()
        ->and($user?->hasRole('super_admin'))->toBeTrue();

    $credentialsPath = storage_path('app/install-credentials.txt');
    expect(File::exists($credentialsPath))->toBeTrue()
        ->and(File::get($credentialsPath))->toContain('installer@test.local')
        ->and(File::exists(storage_path('app/.install-complete')))->toBeTrue();
});

it('does not recreate admin without force flag', function (): void {
    User::factory()->create([
        'email' => 'existing@test.local',
        'password' => 'old-password',
    ]);

    artisan('app:install', [
        '--email' => 'existing@test.local',
        '--password' => 'new-password',
        '--no-interaction' => true,
    ])->assertSuccessful();

    expect(User::query()->where('email', 'existing@test.local')->count())->toBe(1);
});

it('does not overwrite the database connection on an existing env', function (): void {
    $env = base_path('.env');

    if (! File::exists($env)) {
        File::copy(base_path('.env.example'), $env);
    }

    File::put($env, (string) preg_replace(
        '/^DB_CONNECTION=.*$/m',
        'DB_CONNECTION=mysql',
        File::get($env),
    ));

    artisan('app:install', [
        '--email' => 'guard@test.local',
        '--password' => 'secret-pass-99',
        '--no-interaction' => true,
    ])->assertSuccessful();

    expect(File::get($env))
        ->toContain('DB_CONNECTION=mysql')
        ->not->toContain('DB_CONNECTION=sqlite');
});

it('adds missing permissions, roles and the food library when re-run', function (): void {
    Permission::findOrCreate('ViewAny:CheckIn', 'web');

    artisan('app:install', [
        '--email' => 'upgrade@test.local',
        '--password' => 'secret-pass-99',
        '--no-interaction' => true,
    ])->assertSuccessful();

    $permissions = Permission::query()->pluck('name');

    expect($permissions)->toContain('ViewAny:GymClass', 'ViewAny:PayrollPeriod', 'ViewAny:Sale', 'Create:FoodLog', 'Create:WorkoutLog')
        ->and(Role::query()->pluck('name'))->toContain('super_admin', 'employee', 'client', 'instructor')
        ->and(FoodItem::query()->exists())->toBeTrue();
});

it('keeps the application name and url of an existing env', function (): void {
    $env = base_path('.env');

    if (! File::exists($env)) {
        File::copy(base_path('.env.example'), $env);
    }

    $content = (string) preg_replace(['/^APP_NAME=.*$/m', '/^APP_URL=.*$/m'], ['APP_NAME="My Gym"', 'APP_URL=https://beta.example.test'], File::get($env));
    File::put($env, $content);

    artisan('app:install', [
        '--email' => 'keep@test.local',
        '--password' => 'secret-pass-99',
        '--no-interaction' => true,
    ])->assertSuccessful();

    expect(File::get($env))
        ->toContain('APP_NAME="My Gym"')
        ->toContain('APP_URL=https://beta.example.test');
});
