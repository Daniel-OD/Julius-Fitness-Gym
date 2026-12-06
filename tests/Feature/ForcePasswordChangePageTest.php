<?php

use App\Filament\Auth\ForcePasswordChange;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;

uses(RefreshDatabase::class);

function passwordPageAdmin(bool $mustChange): User
{
    $user = User::factory()->create(['must_change_password' => $mustChange]);
    $user->assignRole(Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']));

    return $user;
}

it('redirects to the panel when no password change is required', function (): void {
    actingAs(passwordPageAdmin(false))
        ->get(ForcePasswordChange::getUrl(panel: 'admin'))
        ->assertRedirect(Filament::getPanel('admin')->getUrl());
});

it('shows the form when a password change is required', function (): void {
    actingAs(passwordPageAdmin(true))
        ->get(ForcePasswordChange::getUrl(panel: 'admin'))
        ->assertSuccessful()
        ->assertSee(__('app.auth.change_password'));
});
