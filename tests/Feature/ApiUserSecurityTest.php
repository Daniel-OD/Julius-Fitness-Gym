<?php

use App\Enums\Status;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\deleteJson;
use function Pest\Laravel\getJson;
use function Pest\Laravel\patchJson;
use function Pest\Laravel\postJson;
use function Pest\Laravel\withToken;

uses(RefreshDatabase::class);

function roleWith(string $name, array $permissions = []): Role
{
    $role = Role::firstOrCreate(['name' => $name, 'guard_name' => 'web']);

    foreach ($permissions as $permission) {
        $role->givePermissionTo(Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']));
    }

    return $role;
}

function userManager(): User
{
    $user = User::factory()->create();
    $user->assignRole(roleWith('manager', ['Create:User', 'Update:User', 'Delete:User', 'ViewAny:Member']));

    return $user;
}

function superAdminUser(): User
{
    $user = User::factory()->create();
    $user->assignRole(roleWith('super_admin'));

    return $user;
}

/**
 * @return array<string, mixed>
 */
function newUserPayload(Role $role): array
{
    return [
        'name' => 'New User',
        'email' => 'new-user@example.com',
        'password' => 'password-123',
        'password_confirmation' => 'password-123',
        'role_ids' => [$role->id],
    ];
}

it('does not let a user manager grant a role beyond their own rights', function (string $name, array $permissions): void {
    $manager = userManager();
    $role = roleWith($name, $permissions);
    Sanctum::actingAs($manager);

    patchJson("/api/v1/users/{$manager->id}", ['role_ids' => [$role->id]])->assertForbidden();
    postJson('/api/v1/users', newUserPayload($role))->assertForbidden();

    expect($manager->fresh()->hasRole($name))->toBeFalse()
        ->and(User::query()->where('email', 'new-user@example.com')->exists())->toBeFalse();
})->with([
    'super_admin' => ['super_admin', []],
    'owner' => ['owner', []],
    'wider role' => ['accountant', ['ViewAny:Invoice']],
]);

it('lets a user manager grant a role within their own rights', function (): void {
    $role = roleWith('viewer', ['ViewAny:Member']);
    Sanctum::actingAs(userManager());

    postJson('/api/v1/users', newUserPayload($role))->assertSuccessful();
});

it('does not let a user manager change or delete a super admin', function (): void {
    $admin = superAdminUser();
    Sanctum::actingAs(userManager());

    patchJson("/api/v1/users/{$admin->id}", ['password' => 'taken-over-123', 'password_confirmation' => 'taken-over-123'])->assertForbidden();
    deleteJson("/api/v1/users/{$admin->id}")->assertForbidden();

    expect($admin->fresh()->trashed())->toBeFalse();
});

it('lets a super admin grant any role', function (): void {
    Sanctum::actingAs(superAdminUser());

    postJson('/api/v1/users', newUserPayload(roleWith('owner')))->assertSuccessful();
});

it('refuses to issue a token to a deactivated user', function (): void {
    $user = User::factory()->create(['password' => 'password-123', 'status' => Status::Inactive]);

    postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'password-123'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('email');

    expect($user->tokens()->count())->toBe(0);
});

it('rejects an existing token once the user is deactivated', function (): void {
    $user = User::factory()->create(['status' => Status::Active]);
    $token = $user->createToken('device')->plainTextToken;
    $user->update(['status' => Status::Inactive]);

    withToken($token);

    getJson('/api/v1/me')->assertForbidden();
    getJson('/api/user')->assertForbidden();
});
