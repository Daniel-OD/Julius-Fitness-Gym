<?php

use App\Contracts\SettingsRepository;
use App\Enums\Status;
use App\Models\Member;
use App\Models\Plan;
use App\Support\PublicLocale;
use Illuminate\Foundation\Testing\RefreshDatabase;

use function Pest\Laravel\from;
use function Pest\Laravel\get;
use function Pest\Laravel\withSession;

uses(RefreshDatabase::class);

it('renders homepage in romanian by default', function (): void {
    get(route('home'))
        ->assertOk()
        ->assertSee('Antrenează.')
        ->assertSee('Servicii');
});

it('switches homepage language via locale route', function (): void {
    from(route('home'))
        ->get(route('public.locale', ['locale' => 'en']))
        ->assertRedirect(route('home'))
        ->assertSessionHas(PublicLocale::SESSION_KEY, 'en');

    get(route('home'))
        ->assertOk()
        ->assertSee('Train.')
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
        ->assertDontSee(__('public.hero.title_train', [], 'it'));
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

it('lists the four services offered by the gym', function (string $locale, array $titles): void {
    withSession([PublicLocale::SESSION_KEY => $locale])
        ->get(route('home'))
        ->assertOk()
        ->assertSeeInOrder($titles)
        ->assertDontSee('spinning');
})->with([
    'ro' => ['ro', ['Antrenament 1 la 1', 'Antrenament de grup', 'Clasă de circuit', 'Antrenament de forță']],
    'en' => ['en', ['1-on-1 training', 'Group training', 'Circuit class', 'Strength training']],
    'it' => ['it', ['Allenamento 1 a 1', 'Allenamento di gruppo', 'Lezione a circuito', 'Allenamento di forza']],
    'hu' => ['hu', ['1-1 edzés', 'Csoportos edzés', 'Köredzés', 'Erőedzés']],
]);

it('links to the gym social pages in the footer', function (): void {
    get(route('home'))
        ->assertOk()
        ->assertSee('https://www.facebook.com/JuliusFitnessGym/', false)
        ->assertSee('https://www.instagram.com/fitgym.jibou/', false)
        ->assertSee('https://www.tiktok.com/@fit.gym.jibou', false);
});

it('shows the current opening hours', function (): void {
    get(route('home'))
        ->assertOk()
        ->assertSee('08:00 – 22:00')
        ->assertSee('08:00 – 16:00')
        ->assertSee('Dum: închis')
        ->assertDontSee('23:00')
        ->assertDontSee('Deschis zilnic');
});

it('labels short plans by their real length', function (): void {
    Plan::factory()->create(['status' => Status::Active, 'days' => 14, 'amount' => 100]);
    Plan::factory()->create(['status' => Status::Active, 'days' => 1, 'amount' => 20]);

    get(route('home'))
        ->assertOk()
        ->assertSee('/ 14 zile')
        ->assertSee('1 zi')
        ->assertDontSee('1 zile')
        ->assertDontSee('/ lună');
});

it('shows a call link for each gym phone number', function (): void {
    /** @var SettingsRepository $settings */
    $settings = app(SettingsRepository::class);
    $settings->put([
        ...$settings->get(),
        'general' => [
            ...($settings->get()['general'] ?? []),
            'gym_contact' => '0736 624 885 / 0740 666 085',
        ],
    ]);

    get(route('home'))
        ->assertOk()
        ->assertSee('tel:0736624885', false)
        ->assertSee('tel:0740666085', false);
});
