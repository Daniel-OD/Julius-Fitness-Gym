<?php

use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;

use function Pest\Laravel\getJson;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $user = User::factory()->create();
    $user->givePermissionTo(Permission::firstOrCreate(['name' => 'ViewAny:Member', 'guard_name' => 'web']));
    Sanctum::actingAs($user);
});

it('sorts the index when a sort parameter is given', function (): void {
    Member::factory()->create(['name' => 'Zoe']);
    Member::factory()->create(['name' => 'Ana']);

    getJson('/api/v1/members?sort=name')
        ->assertOk()
        ->assertJsonPath('data.0.name', 'Ana');
});

it('loads relations when an include parameter is given', function (): void {
    Member::factory()->create();

    getJson('/api/v1/members?include=subscriptions')->assertOk();
});

it('rejects malformed query parameters with a 400', function (string $query, string $errorKey): void {
    getJson('/api/v1/members?'.$query)
        ->assertBadRequest()
        ->assertJsonStructure(['errors' => [$errorKey]]);
})->with([
    'sort as list' => ['sort[]=name', 'sort'],
    'include as list' => ['include[]=subscriptions', 'include'],
    'filter as text' => ['filter=abc', 'filter'],
    'broken range' => ['filter[created_at]=..', 'filter.created_at'],
    'unknown trashed value' => ['trashed=maybe', 'trashed'],
]);
