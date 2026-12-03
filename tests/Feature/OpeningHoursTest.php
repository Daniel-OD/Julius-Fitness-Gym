<?php

use App\Contracts\SettingsRepository;
use App\Filament\Pages\Settings;
use App\Helpers\Helpers;
use App\Support\OpeningHours;
use Livewire\Livewire;

afterEach(function (): void {
    Helpers::setTestSettingsOverride(null);
});

it('shows the default opening hours on the home page', function (): void {
    Helpers::setTestSettingsOverride(['general' => []]);

    $response = $this->get(route('home'))->assertOk();

    foreach (OpeningHours::DEFAULTS as $hours) {
        $response->assertSee($hours);
    }
});

it('shows configured hours and keeps the default for blank ones', function (): void {
    Helpers::setTestSettingsOverride(['general' => ['opening_hours' => ['weekdays' => '07:15 – 21:45', 'sunday' => '  ']]]);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('07:15 – 21:45')
        ->assertDontSee(OpeningHours::DEFAULTS['weekdays'])
        ->assertSee(OpeningHours::DEFAULTS['sunday']);
});

it('edits the opening hours from the settings page', function (): void {
    app(SettingsRepository::class)->put(['general' => []]);

    Livewire::actingAs(adminPanelUser())
        ->test(Settings::class)
        ->assertSchemaStateSet(['general.opening_hours.saturday' => OpeningHours::DEFAULTS['saturday']])
        ->fillForm(['general' => ['opening_hours' => ['saturday' => '09:00 – 14:00']]])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(app(SettingsRepository::class)->get()['general']['opening_hours']['saturday'])->toBe('09:00 – 14:00');
});
