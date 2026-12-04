<?php

use App\Contracts\SettingsRepository;
use App\Filament\Pages\Settings;
use App\Models\ClassSchedule;
use App\Models\GymClass;
use App\Models\Plan;
use App\Support\PublicLocale;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Livewire\Livewire;

use function Pest\Laravel\get;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->originalSettings = app(SettingsRepository::class)->get();
});

afterEach(function (): void {
    app(SettingsRepository::class)->put($this->originalSettings);
});

it('shows no invented figures and hides sections without content', function (): void {
    get(route('home'))
        ->assertOk()
        ->assertDontSee('1.200+')
        ->assertDontSee('1,200+')
        ->assertDontSee('id="intrebari"', false)
        ->assertDontSee('id="sala"', false)
        ->assertDontSee('id="antrenori"', false);
});

it('labels only the plans the owner featured and lists what they include', function (): void {
    Plan::factory()->count(2)->create(['status' => 'active']);

    get(route('home'))->assertOk()->assertDontSee(__('public.plans.popular'));

    Plan::query()->first()->update(['is_featured' => true, 'features' => ['Acces la saună']]);

    get(route('home'))->assertOk()->assertSee(__('public.plans.popular'))->assertSee('Acces la saună');
});

it('shows the questions and photos saved in settings', function (): void {
    $settings = $this->originalSettings;
    $settings['general']['faq'] = [['question' => 'Aveți parcare?', 'answer' => 'Răspuns de test']];
    $settings['general']['gallery'] = ['website/sala.jpg'];
    app(SettingsRepository::class)->put($settings);

    get(route('home'))
        ->assertOk()
        ->assertSee('Aveți parcare?')
        ->assertSee('storage/website/sala.jpg', false);
});

it('edits the public questions from the settings page', function (): void {
    app(SettingsRepository::class)->put(['general' => []]);

    Livewire::actingAs(adminPanelUser())
        ->test(Settings::class)
        ->fillForm(['general' => ['faq' => [['question' => 'Există dușuri?', 'answer' => 'Răspuns de test']]]])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(array_values(app(SettingsRepository::class)->get()['general']['faq'])[0]['question'])->toBe('Există dușuri?');
});

it('guides a first visit and groups classes by time of day', function (): void {
    $gymClass = GymClass::factory()->create(['is_active' => true]);

    foreach (['08:00:00', '19:00:00'] as $time) {
        ClassSchedule::factory()->create(['gym_class_id' => $gymClass->id, 'day_of_week' => 1, 'start_time' => $time, 'is_active' => true]);
    }

    get(route('home'))
        ->assertOk()
        ->assertSee('id="prima-data"', false)
        ->assertSee(__('public.goals.zero.name'))
        ->assertSeeInOrder([__('public.periods.morning'), '08:00', __('public.periods.evening'), '19:00'])
        ->assertDontSee(__('public.periods.noon'));
});

it('shows the cheapest price and puts the main photo behind the headline', function (): void {
    Plan::factory()->create(['status' => 'active', 'amount' => 90]);
    $settings = $this->originalSettings;
    $settings['general']['hero_image'] = 'website/hero.jpg';
    app(SettingsRepository::class)->put($settings);

    get(route('home'))
        ->assertOk()
        ->assertSee(__('public.board.price_from', ['price' => '90 '.__('public.ui.currency')]))
        ->assertSeeInOrder(['storage/website/hero.jpg', '<h1'], false);
});

it('renders the full home page without missing texts in every public language', function (string $locale): void {
    $gymClass = GymClass::factory()->create(['is_active' => true]);
    ClassSchedule::factory()->create(['gym_class_id' => $gymClass->id, 'day_of_week' => 1, 'start_time' => '08:00:00', 'is_active' => true]);
    Plan::factory()->create(['status' => 'active']);

    $this->withSession([PublicLocale::SESSION_KEY => $locale])
        ->get(route('home'))
        ->assertOk()
        ->assertSee(__('public.hero.title', [], $locale))
        ->assertDontSee('public.');

    foreach (['hero', 'board', 'first', 'goals', 'activities', 'periods', 'gallery', 'faq', 'trainers'] as $group) {
        expect(array_keys(Arr::dot(trans("public.{$group}", [], $locale))))
            ->toEqualCanonicalizing(array_keys(Arr::dot(trans("public.{$group}", [], 'en'))));
    }
})->with(['ro', 'en', 'it', 'hu']);
