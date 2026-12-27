<?php

use App\Models\User;

use function Pest\Laravel\actingAs;

it('shows the profile page in Romanian', function () {
    app()->setLocale('ro');

    expect(__('Profile Information'))->toBe('Datele contului')
        ->and(__('Delete Account'))->toBe('Șterge contul');

    app()->setLocale('en');

    actingAs(User::factory()->create())
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertSee('min-h-11', false);
});
