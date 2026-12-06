<?php

use App\Contracts\SettingsRepository;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\deleteJson;
use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;
use function Pest\Laravel\putJson;

uses(RefreshDatabase::class);

/**
 * User with zero permissions — simulates employee or low-privilege token.
 */
function unprivilegedUser(): User
{
    $role = Role::firstOrCreate(['name' => 'unprivileged', 'guard_name' => 'web']);
    $user = User::factory()->create();
    $user->assignRole($role);

    return $user;
}

// ─── Every protected endpoint returns 403 for a user with no permissions ─────

it('GET /api/v1/members returns 403 without ViewAny:Member', function (): void {
    Sanctum::actingAs(unprivilegedUser());

    getJson('/api/v1/members')->assertForbidden();
});

it('POST /api/v1/members returns 403 without Create:Member', function (): void {
    Sanctum::actingAs(unprivilegedUser());

    postJson('/api/v1/members', [
        'name' => 'x', 'email' => 'x@x.com', 'contact' => '0700',
    ])->assertForbidden();
});

it('GET /api/v1/plans returns 403 without ViewAny:Plan', function (): void {
    Sanctum::actingAs(unprivilegedUser());

    getJson('/api/v1/plans')->assertForbidden();
});

it('GET /api/v1/services returns 403 without ViewAny:Service', function (): void {
    Sanctum::actingAs(unprivilegedUser());

    getJson('/api/v1/services')->assertForbidden();
});

it('GET /api/v1/subscriptions returns 403 without ViewAny:Subscription', function (): void {
    Sanctum::actingAs(unprivilegedUser());

    getJson('/api/v1/subscriptions')->assertForbidden();
});

it('GET /api/v1/invoices returns 403 without ViewAny:Invoice', function (): void {
    Sanctum::actingAs(unprivilegedUser());

    getJson('/api/v1/invoices')->assertForbidden();
});

it('GET /api/v1/settings returns 403 without View:Settings', function (): void {
    Sanctum::actingAs(unprivilegedUser());

    getJson('/api/v1/settings')->assertForbidden();
});

it('PUT /api/v1/settings returns 403 without Update:Settings', function (): void {
    Sanctum::actingAs(unprivilegedUser());

    putJson('/api/v1/settings', [])->assertForbidden();
});

it('GET /api/v1/analytics/financial returns 403 without ViewAny:Invoice', function (): void {
    Sanctum::actingAs(unprivilegedUser());

    getJson('/api/v1/analytics/financial')->assertForbidden();
});

it('GET /api/v1/analytics/membership returns 403 without ViewAny:Member', function (): void {
    Sanctum::actingAs(unprivilegedUser());

    getJson('/api/v1/analytics/membership')->assertForbidden();
});

it('GET /api/v1/analytics/cashflow-trend returns 403 without ViewAny:Invoice', function (): void {
    Sanctum::actingAs(unprivilegedUser());

    getJson('/api/v1/analytics/cashflow-trend')->assertForbidden();
});

it('GET /api/v1/analytics/expense-categories returns 403 without ViewAny:Expense', function (): void {
    Sanctum::actingAs(unprivilegedUser());

    getJson('/api/v1/analytics/expense-categories')->assertForbidden();
});

it('GET /api/v1/analytics/top-plans returns 403 without ViewAny:Plan', function (): void {
    Sanctum::actingAs(unprivilegedUser());

    getJson('/api/v1/analytics/top-plans')->assertForbidden();
});

// ─── Unauthenticated access is always 401 ─────────────────────────────────

it('unauthenticated request to members returns 401', function (): void {
    getJson('/api/v1/members')->assertUnauthorized();
});

it('unauthenticated request to settings returns 401', function (): void {
    getJson('/api/v1/settings')->assertUnauthorized();
});

it('unauthenticated request to analytics returns 401', function (): void {
    getJson('/api/v1/analytics/financial')->assertUnauthorized();
});

// ─── Soft-delete restore/force require correct permissions ────────────────

it('restore returns 403 without Restore:Member permission', function (): void {
    Sanctum::actingAs(unprivilegedUser());
    $member = Member::factory()->create();
    $member->delete();

    postJson("/api/v1/members/{$member->id}/restore")->assertForbidden();
});

it('force-delete returns 403 without ForceDelete:Member permission', function (): void {
    Sanctum::actingAs(unprivilegedUser());
    $member = Member::factory()->create();
    $member->delete();

    deleteJson("/api/v1/members/{$member->id}/force")->assertForbidden();
});

/**
 * @param  list<string>  $permissions
 */
function settingsUser(array $permissions): User
{
    $user = User::factory()->create();

    foreach ($permissions as $permission) {
        $user->givePermissionTo(Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']));
    }

    return $user;
}

function fakeMailSettings(): void
{
    app()->instance(SettingsRepository::class, new class implements SettingsRepository
    {
        private array $settings = ['mail' => ['smtp_password' => 'smtp-secret', 'resend_api_key' => 're_secret', 'smtp_host' => 'smtp.test']];

        public function get(): array
        {
            return $this->settings;
        }

        public function put(array $settings): void
        {
            $this->settings = $settings;
        }
    });
}

it('GET /api/v1/settings never returns mail secrets', function (): void {
    fakeMailSettings();
    Sanctum::actingAs(settingsUser(['View:Settings']));

    getJson('/api/v1/settings')
        ->assertOk()
        ->assertJsonPath('data.mail.smtp_host', 'smtp.test')
        ->assertJsonPath('data.mail.smtp_password', '')
        ->assertJsonPath('data.mail.resend_api_key', '');
});

it('PUT /api/v1/settings is forbidden with only View:Settings', function (): void {
    fakeMailSettings();
    Sanctum::actingAs(settingsUser(['View:Settings']));

    putJson('/api/v1/settings', ['general' => ['gym_name' => 'x']])->assertForbidden();
});

it('PUT /api/v1/settings with Update:Settings keeps and hides mail secrets', function (): void {
    fakeMailSettings();
    Sanctum::actingAs(settingsUser(['Update:Settings']));

    putJson('/api/v1/settings', ['general' => ['gym_name' => 'New']])
        ->assertOk()
        ->assertJsonPath('data.general.gym_name', 'New')
        ->assertJsonPath('data.mail.smtp_password', '');

    expect(app(SettingsRepository::class)->get()['mail']['smtp_password'])->toBe('smtp-secret');
});
