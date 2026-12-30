<?php

use App\Support\PublicLocale;
use Illuminate\Foundation\Testing\RefreshDatabase;

use function Pest\Laravel\get;
use function Pest\Laravel\withSession;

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

it('explains how to start in every public language instead of showing gym figures', function (string $locale): void {
    withSession([PublicLocale::SESSION_KEY => $locale]);

    $response = get(route('home'))->assertOk()->assertDontSee('1.200+');

    $response->assertSeeInOrder([
        trans('public.start.title', locale: $locale),
        ...array_column(trans('public.start.steps', locale: $locale), 'title'),
    ]);
})->with(['ro', 'en', 'it', 'hu']);
