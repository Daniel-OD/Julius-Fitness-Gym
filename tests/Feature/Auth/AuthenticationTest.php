<?php

use App\Models\User;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertGuest;
use function Pest\Laravel\get;

test('legacy login screen returns not found', function (): void {
    get('/login')->assertNotFound();
});

test('users can logout via breeze logout route', function (): void {
    $user = User::factory()->create();

    $response = actingAs($user)->post('/logout');

    assertGuest();
    $response->assertRedirect('/');
});
