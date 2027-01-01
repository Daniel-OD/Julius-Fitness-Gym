<?php

use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertAuthenticatedAs;
use function Pest\Laravel\assertGuest;
use function Pest\Laravel\get;
use function Pest\Laravel\post;

uses(RefreshDatabase::class);

it('ships a staff app of its own, with icons that exist', function (): void {
    $staff = json_decode(file_get_contents(public_path('staff.webmanifest')), true, flags: JSON_THROW_ON_ERROR);
    $member = json_decode(file_get_contents(public_path('manifest.webmanifest')), true, flags: JSON_THROW_ON_ERROR);

    expect($staff['id'])->not->toBe($member['id'])
        ->and($staff['short_name'])->not->toBe($member['short_name'])
        ->and($staff['start_url'])->toBe(route('staff.app', absolute: false))
        ->and($staff['display'])->toBe('standalone');

    foreach ($staff['icons'] as $icon) {
        [$width, $height] = getimagesize(public_path($icon['src']));

        expect("{$width}x{$height}")->toBe($icon['sizes']);
    }
});

it('offers the staff app, not the member one, on the team login', function (string $url): void {
    get($url)
        ->assertOk()
        ->assertSee('staff.webmanifest', false)
        ->assertDontSee('manifest.webmanifest"', false)
        ->assertDontSee('data-staff-install-button', false)
        ->assertDontSee('id="jf-staff-install"', false);
})->with(['/staff/login', '/office/login']);

it('puts the install button in the account menu after sign in', function (string $role, string $url): void {
    Filament::setCurrentPanel(Filament::getPanel($url === '/office' ? 'office' : 'admin'));

    actingAs(User::factory()->create()->assignRole(Role::findOrCreate($role, 'web')))
        ->get($url)
        ->assertOk()
        ->assertSee('staff.webmanifest', false)
        ->assertSee('data-staff-install-button', false)
        ->assertSee('id="jf-staff-install"', false);
})->with([
    'administrator' => ['super_admin', '/admin/dashboard'],
    'employee' => ['employee', '/office'],
]);

it('sends a signed out staff app to the team login', function (): void {
    get(route('staff.app'))->assertRedirect(route('filament.admin.auth.login'));
});

it('opens the staff app on the user\'s own panel without signing them out', function (): void {
    $employee = User::factory()->create()->assignRole(Role::findOrCreate('employee', 'web'));

    actingAs($employee)
        ->get(route('staff.app'))
        ->assertRedirect(Filament::getPanel('office')->getUrl());

    assertAuthenticatedAs($employee, 'web');
});

it('lands on the team login after signing out of a panel', function (): void {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    actingAs(User::factory()->create()->assignRole(Role::findOrCreate('super_admin', 'web')));

    post(route('filament.admin.auth.logout'))->assertRedirect();
    assertGuest('web');

    get(Filament::getPanel('admin')->getUrl())->assertRedirect(route('filament.admin.auth.login'));
});
