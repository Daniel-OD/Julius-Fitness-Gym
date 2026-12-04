<?php

use App\Contracts\SettingsRepository;
use App\Models\Member;
use App\Support\PublicLocale;
use Illuminate\Foundation\Testing\RefreshDatabase;

use function Pest\Laravel\from;
use function Pest\Laravel\get;
use function Pest\Laravel\withSession;

uses(RefreshDatabase::class);

it('renders homepage in romanian by default', function (): void {
    get(route('home'))
        ->assertOk()
        ->assertSee(__('public.hero.title', [], 'ro'))
        ->assertSee('Servicii')
        ->assertSee('id="jf-critical"', false)
        ->assertSee('width="36" height="36"', false)
        ->assertSee('rel="stylesheet"', false);
});

it('switches homepage language via locale route', function (): void {
    from(route('home'))
        ->get(route('public.locale', ['locale' => 'en']))
        ->assertRedirect(route('home'))
        ->assertSessionHas(PublicLocale::SESSION_KEY, 'en');

    get(route('home'))
        ->assertOk()
        ->assertSee(__('public.hero.title', [], 'en'))
        ->assertSee('Services');
});

it('does not apply public locale on member portal routes', function (): void {
    // Pin the app default locale so the assertion does not depend on the
    // (gitignored) settings file, which is empty in CI.
    /** @var SettingsRepository $settings */
    $settings = app(SettingsRepository::class);
    $settings->put([
        ...$settings->get(),
        'general' => [
            ...($settings->get()['general'] ?? []),
            'locale' => 'ro',
        ],
    ]);

    $member = Member::factory()->create([
        'password' => 'password',
        'email_verified_at' => now(),
    ]);

    withSession([PublicLocale::SESSION_KEY => 'it'])
        ->actingAs($member, 'member')
        ->get(route('member.plans'))
        ->assertOk()
        ->assertSee(__('app.member.plans.title', [], 'ro'))
        ->assertDontSee(__('public.hero.title', [], 'it'));
});

it('rejects unsupported public locale', function (): void {
    from(route('home'))
        ->get('/locale/fr')
        ->assertNotFound();
});

it('carries a supported public locale choice over to member portal routes', function (): void {
    // Pin the app default locale so the assertion does not depend on the
    // (gitignored) settings file, which is empty in CI.
    /** @var SettingsRepository $settings */
    $settings = app(SettingsRepository::class);
    $settings->put([
        ...$settings->get(),
        'general' => [
            ...($settings->get()['general'] ?? []),
            'locale' => 'ro',
        ],
    ]);

    $member = Member::factory()->create([
        'password' => 'password',
        'email_verified_at' => now(),
    ]);

    withSession([PublicLocale::SESSION_KEY => 'en'])
        ->actingAs($member, 'member')
        ->get(route('member.plans'))
        ->assertOk()
        ->assertSee(__('app.member.plans.title', [], 'en'))
        ->assertDontSee(__('app.member.plans.title', [], 'ro'));
});
