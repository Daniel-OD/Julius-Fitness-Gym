<?php

use App\Contracts\SettingsRepository;
use App\Filament\Pages\Settings;
use App\Helpers\Helpers;
use App\Support\Modules;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function (): void {
    config(['modules.default_enabled' => false]);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->actingAs(adminPanelUser());
});

afterEach(fn () => Helpers::setTestSettingsOverride(null));

it('shows five module toggles, all off on an install without a modules key', function (): void {
    app(SettingsRepository::class)->put(['general' => ['gym_name' => 'Gym']]);

    $component = Livewire::test(Settings::class);

    foreach (Modules::KEYS as $key) {
        $component->assertSet("data.modules.{$key}", false);
    }
});

it('saves a switched on module and leaves the others off', function (): void {
    app(SettingsRepository::class)->put(['general' => ['gym_name' => 'Gym', 'admin_email' => 'owner@example.test']]);

    Livewire::test(Settings::class)
        ->set('data.modules.shop', true)
        ->call('save')
        ->assertHasNoErrors();

    expect(Modules::enabled('shop'))->toBeTrue()
        ->and(Modules::enabled('hr'))->toBeFalse()
        ->and(Modules::enabled('leads'))->toBeFalse()
        ->and(data_get(Helpers::getSettings(), 'general.gym_name'))->toBe('Gym');
});

it('keeps a switched on module when another tab is saved', function (): void {
    app(SettingsRepository::class)->put([
        'general' => ['gym_name' => 'Gym'],
        'modules' => ['shop' => true],
    ]);

    Livewire::test(Settings::class)
        ->set('data.general.gym_name', 'Renamed')
        ->call('save')
        ->assertHasNoErrors();

    expect(Modules::enabled('shop'))->toBeTrue()
        ->and(data_get(Helpers::getSettings(), 'general.gym_name'))->toBe('Renamed');
});

it('can switch a module off again', function (): void {
    app(SettingsRepository::class)->put(['general' => ['gym_name' => 'Gym'], 'modules' => ['classes' => true]]);

    Livewire::test(Settings::class)
        ->set('data.modules.classes', false)
        ->call('save');

    expect(Modules::enabled('classes'))->toBeFalse();
});
