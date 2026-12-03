<?php

use App\Helpers\Helpers;
use App\Models\ClassSchedule;
use App\Models\GymClass;
use App\Models\Member;
use App\Models\Plan;
use App\Models\User;
use App\Support\PublicContact;
use App\Support\PublicLocale;
use Database\Seeders\EmployeeRoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Laravel\post;
use function Pest\Laravel\withSession;

uses(RefreshDatabase::class);

afterEach(function (): void {
    Helpers::setTestSettingsOverride(null);
    Carbon::setTestNow();
});

it('shows only the contact details configured in settings', function (): void {
    Helpers::setTestSettingsOverride([
        'general' => [
            'gym_contact' => '+40 721 000 111',
            'gym_email' => 'salut@example.test',
            'address' => 'Strada Exemplu 1',
            'city' => 'Cluj-Napoca',
        ],
    ]);

    get(route('home'))
        ->assertOk()
        ->assertSee('href="tel:+40721000111"', false)
        ->assertSee('mailto:salut@example.test', false)
        ->assertSee('Strada Exemplu 1, Cluj-Napoca');
});

it('does not show a placeholder phone number when none is configured', function (): void {
    Helpers::setTestSettingsOverride(['general' => []]);

    get(route('home'))
        ->assertOk()
        ->assertDontSee('tel:', false);

    expect(PublicContact::fromSettings([])->isEmpty())->toBeTrue();
});

it('lists the classes of the current day on the today board', function (): void {
    Carbon::setTestNow(Carbon::parse('2026-12-03 10:00:00'));

    $gymClass = GymClass::factory()->create(['name' => 'Joi Power', 'is_active' => true]);
    ClassSchedule::factory()->create([
        'gym_class_id' => $gymClass->id,
        'day_of_week' => 4,
        'start_time' => '18:00:00',
        'is_active' => true,
    ]);

    get(route('home'))
        ->assertOk()
        ->assertSeeInOrder([__('public.site.today_classes', [], 'ro'), 'Joi Power'])
        ->assertSee('href="#clase"', false)
        ->assertSee(__('public.site.sign_in_to_book', [], 'ro'));
});

it('hides class navigation when no classes are scheduled', function (): void {
    get(route('home'))
        ->assertOk()
        ->assertDontSee('href="#clase"', false);
});

it('links plans to registration with the chosen plan', function (): void {
    $plan = Plan::factory()->create(['status' => 'active', 'amount' => 99.50]);

    get(route('home'))
        ->assertOk()
        ->assertSee(route('member.register', ['plan' => $plan->id]), false)
        ->assertSee('99,50')
        ->assertSee(__('public.site.join_title', [], 'ro'));
});

it('translates the public site strings in every public locale', function (): void {
    $expected = array_keys(trans('public.site', [], 'en'));

    foreach (PublicLocale::supported() as $locale) {
        expect(array_keys(trans('public.site', [], $locale)))->toBe($expected);
    }

    withSession([PublicLocale::SESSION_KEY => 'hu'])
        ->get(route('home'))
        ->assertSee(__('public.site.today', [], 'hu'));
});

it('renders the password reset request page with romanian errors', function (): void {
    app()->setLocale('ro');
    Helpers::setTestSettingsOverride(['general' => ['locale' => 'ro']]);

    get('/forgot-password')
        ->assertOk()
        ->assertSee(__('app.auth_pages.forgot_title', [], 'ro'))
        ->assertSee('name="robots" content="noindex"', false);

    post('/forgot-password', ['email' => ''])
        ->assertSessionHasErrors(['email' => 'Câmpul email este obligatoriu.']);
});

it('offers staff a way to reset the password or switch to the member portal', function (): void {
    get('/staff/login')
        ->assertOk()
        ->assertSee(route('password.request'), false)
        ->assertSee(route('member.login'), false);
});

it('shows a clear result and a way home on the member check-in screen', function (): void {
    get(route('checkin.scan', Str::random(32)))
        ->assertNotFound()
        ->assertSee('data-tone="danger"', false)
        ->assertSee(__('app.scan_screens.back_home'));
});

it('offers a single checkout action when the member is already present', function (): void {
    Helpers::setTestSettingsOverride(['checkin' => ['enabled' => true, 'require_active_subscription' => false]]);
    $member = Member::factory()->create(['checkin_token' => Str::random(32)]);
    $member->checkIns()->create(['checked_in_at' => now(), 'status' => 'success']);

    get(route('checkin.scan', $member->checkin_token))
        ->assertSee('data-tone="warning"', false)
        ->assertSee(route('checkin.checkout', $member->checkin_token), false)
        ->assertDontSee('http-equiv="refresh"', false);
});

it('gives the reception scanner localised failure messages', function (): void {
    $this->seed(EmployeeRoleSeeder::class);
    $user = User::factory()->create();
    $user->assignRole('employee');

    actingAs($user)->get(route('reception.scan'))
        ->assertOk()
        ->assertSee('data-session-expired', false)
        ->assertSee('id="camera-retry"', false)
        ->assertSee('id="recent-scans"', false);
});
