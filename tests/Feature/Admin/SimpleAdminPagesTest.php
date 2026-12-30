<?php

use App\Contracts\SettingsRepository;
use App\Filament\Pages\Settings;
use App\Filament\Resources\Plans\Pages\ListPlans;
use App\Helpers\Helpers;
use App\Models\Plan;
use App\Models\Service;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

beforeEach(function (): void {
    Filament::setCurrentPanel('admin');
    actingAs(adminPanelUser());
});

it('creates a plan from a name, a price and a number of days', function (): void {
    $service = Service::factory()->create();
    Plan::factory()->create(['service_id' => $service->id]);

    Livewire::test(ListPlans::class)
        ->callAction('create', ['name' => 'Lunar', 'amount' => 150, 'days' => 30])
        ->assertHasNoActionErrors();

    $plan = Plan::query()->where('name', 'Lunar')->sole();

    expect($plan->code)->toStartWith('PLN-')
        ->and($plan->service_id)->toBe($service->id);
});

it('keeps the settings the page does not show when saving', function (): void {
    $repository = app(SettingsRepository::class);
    $settings = $repository->get();
    $settings['general']['locale'] = 'ro';
    $settings['general']['city'] = 'Cluj-Napoca';
    $settings['checkin']['auto_checkout_after_hours'] = 5;
    $repository->put($settings);

    Livewire::test(Settings::class)
        ->fillForm(['general.gym_contact' => '0722 111 222'])
        ->call('save')
        ->assertHasNoFormErrors();

    $saved = $repository->get();

    expect($saved['general']['gym_contact'])->toBe('0722 111 222')
        ->and($saved['general']['locale'])->toBe('ro')
        ->and($saved['general']['city'])->toBe('Cluj-Napoca')
        ->and($saved['checkin']['auto_checkout_after_hours'])->toBe(5);
});

it('calls the gym number from settings on the home page, and hides the button without one', function (): void {
    $repository = app(SettingsRepository::class);
    $settings = $repository->get();
    $settings['general']['gym_contact'] = '0722 111 222';
    $repository->put($settings);

    get('/')->assertOk()->assertSee('tel:0722111222', false);

    $settings['general']['gym_contact'] = '';
    $repository->put($settings);

    get('/')->assertOk()->assertDontSee('href="tel:', false);
});

it('names currencies in the current language', function (): void {
    app()->setLocale('ro');

    expect(Helpers::currencyName('RON', 'Romanian Leu'))->toBe('Leu românesc');
});

it('keeps the settings page closed to staff who are not administrators', function (): void {
    $user = User::factory()->create(['must_change_password' => false]);
    $user->assignRole(Role::findOrCreate('employee', 'web'));
    actingAs($user);

    get(Settings::getUrl())->assertForbidden();

    actingAs(adminPanelUser());

    get(Settings::getUrl())->assertOk();
});
