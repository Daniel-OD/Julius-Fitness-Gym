<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

use function Pest\Laravel\get;

uses(RefreshDatabase::class);

it('shows the menu button instead of the desktop links below the lg breakpoint', function (): void {
    get(route('home'))
        ->assertOk()
        ->assertSee('lg:hidden', false)
        ->assertSee('items-center gap-1 lg:flex', false)
        ->assertDontSee('md:flex">', false);
});

it('closes the mobile menu with escape and when the window widens', function (): void {
    get(route('home'))
        ->assertOk()
        ->assertSee("event.key === 'Escape'", false)
        ->assertSee("matchMedia('(min-width: 1024px)')", false);
});
