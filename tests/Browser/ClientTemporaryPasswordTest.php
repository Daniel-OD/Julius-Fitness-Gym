<?php

use App\Models\User;
use Spatie\Permission\Models\Role;

it('lets a new client replace the temporary password and reach the portal', function (): void {
    $user = User::factory()->create(['must_change_password' => true]);
    $user->assignRole(Role::findOrCreate('client', 'web'));

    $page = visit('/staff/login');

    $page->fill('[id="form.email"]', $user->email)
        ->fill('[id="form.password"]', 'password')
        ->click('button[type="submit"]')
        ->wait(3)
        ->assertPathIs('/admin/force-password-change')
        ->fill('[id="form.password"]', 'NewSecret123')
        ->fill('[id="form.password_confirmation"]', 'NewSecret123')
        ->press('button[type="submit"]:has-text("Save")')
        ->wait(4)
        ->assertPathIs('/client');

    expect($user->fresh()->must_change_password)->toBeFalse();
});
