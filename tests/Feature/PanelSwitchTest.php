<?php

use App\Models\User;
use Database\Seeders\EmployeeRoleSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;

uses(RefreshDatabase::class);

function switchUser(string $role): User
{
    $role === 'employee'
        ? (new EmployeeRoleSeeder)->run()
        : Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);

    $user = User::factory()->create();
    $user->assignRole($role);

    return $user;
}

it('gives administrators a switch with the current side marked', function (string $role, string $panel): void {
    $html = actingAs(switchUser($role))
        ->followingRedirects()
        ->get(Filament::getPanel($panel)->getUrl())
        ->assertOk()
        ->assertSee('jf-panel-switch', false)
        ->assertSee('href="'.Filament::getPanel('office')->getUrl().'"', false)
        ->assertSee('href="'.Filament::getPanel('admin')->getUrl().'"', false)
        ->getContent();

    $active = preg_quote(Filament::getPanel($panel)->getUrl(), '/');

    expect(preg_match('/href="'.$active.'"\s+class="jf-panel-switch-item jf-active"\s+aria-current="page"/', $html))->toBe(1)
        ->and(substr_count($html, 'jf-panel-switch-item jf-active'))->toBe(1);
})->with(['super_admin', 'owner'])->with(['admin', 'office']);

it('does not show the switch to employees', function (): void {
    actingAs(switchUser('employee'))
        ->followingRedirects()
        ->get(Filament::getPanel('office')->getUrl())
        ->assertOk()
        ->assertDontSee('jf-panel-switch', false);
});
