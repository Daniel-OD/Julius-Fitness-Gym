<?php

use App\Filament\Pages\Dashboard;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

it('has a period filter as soon as the dashboard is mounted', function (): void {
    $user = User::factory()->create();
    $user->assignRole(Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']));

    Livewire::actingAs($user)
        ->test(Dashboard::class)
        ->assertSet('filters.period', '7days');
});
