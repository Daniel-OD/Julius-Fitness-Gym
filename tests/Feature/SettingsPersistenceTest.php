<?php

use App\Contracts\SettingsRepository;
use App\Filament\Pages\Settings;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function (): void {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->actingAs(adminPanelUser());
});

it('can enable subscription expiry emails and keeps settings without a visible field', function (): void {
    $settings = app(SettingsRepository::class);
    $settings->put([
        'general' => ['gym_name' => 'Gym', 'admin_email' => 'owner@example.test'],
        'notifications' => ['whatsapp' => ['enabled' => true, 'provider' => 'meta', 'account_sid' => 'sid-123']],
    ]);

    Livewire::test(Settings::class)
        ->set('data.notifications.email.subscription_expiring', true)
        ->call('save')
        ->assertHasNoErrors();

    $saved = $settings->get();

    expect(data_get($saved, 'notifications.email.subscription_expiring'))->toBeTrue()
        ->and(data_get($saved, 'general.admin_email'))->toBe('owner@example.test')
        ->and(data_get($saved, 'notifications.whatsapp.account_sid'))->toBe('sid-123');
});
