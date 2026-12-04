<?php

use App\Contracts\SettingsRepository;
use App\Filament\Pages\Settings;
use App\Models\Plan;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
