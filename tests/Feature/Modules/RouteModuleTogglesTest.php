<?php

use App\Helpers\Helpers;
use App\Models\ClassSchedule;
use App\Models\Member;
use App\Models\Plan;
use App\Models\Subscription;
use App\Support\Modules;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\Request;
use Laravel\Sanctum\Sanctum;

afterEach(fn () => Helpers::setTestSettingsOverride(null));

function moduleMember(): Member
{
    $member = Member::factory()->create(['email_verified_at' => now(), 'password' => 'Secret-Pass-1', 'status' => 'active']);
    Subscription::factory()->create([
        'member_id' => $member->id,
        'plan_id' => Plan::factory()->create(['status' => 'active'])->id,
        'start_date' => now()->subDay(),
        'end_date' => now()->addMonth(),
        'status' => 'ongoing',
    ]);

    return $member;
}

dataset('member module pages', [
    ['shop', 'member.shop.index'],
    ['shop', 'member.shop.orders'],
    ['classes', 'member.classes.index'],
    ['classes', 'member.classes.my-bookings'],
    ['fitness', 'member.fitness.workout-plan'],
    ['fitness', 'member.fitness.nutrition-plan'],
    ['fitness', 'member.fitness.food-log'],
]);

it('answers 404 on a member portal module page when the module is off and 200 when on', function (string $module, string $route): void {
    $this->actingAs(moduleMember(), 'member');

    setModules([$module => false]);
    $this->get(route($route))->assertNotFound();

    setModules([$module => true]);
    $this->get(route($route))->assertOk();
})->with('member module pages');

it('keeps the member dashboard free of module links when every module is off', function (): void {
    setModules(array_fill_keys(Modules::KEYS, false));
    $this->actingAs(moduleMember(), 'member');

    $this->get(route('member.dashboard'))
        ->assertOk()
        ->assertDontSee(route('member.shop.index'))
        ->assertDontSee(route('member.classes.index'))
        ->assertDontSee(route('member.fitness.workout-plan'));

    $this->get(route('member.qr.show'))
        ->assertOk()
        ->assertDontSee(route('member.shop.index'))
        ->assertDontSee(route('member.classes.index'))
        ->assertDontSee(route('member.fitness.workout-plan'));
});

it('shows module links in the member portal when every module is on', function (): void {
    setModules(array_fill_keys(Modules::KEYS, true));
    $this->actingAs(moduleMember(), 'member');

    $this->get(route('member.dashboard'))
        ->assertOk()
        ->assertSee(route('member.shop.index'))
        ->assertSee(route('member.classes.index'))
        ->assertSee(route('member.fitness.workout-plan'));
});

it('hides the class schedule on the home page when classes are off', function (): void {
    ClassSchedule::factory()->forDay(3)->create();

    setModules(['classes' => false]);
    $this->get(route('home'))->assertOk()->assertDontSee('id="clase"', false)
        ->assertDontSee(route('member.classes.index'));

    setModules(['classes' => true]);
    $this->get(route('home'))->assertOk()->assertSee('id="clase"', false);
});

it('answers 404 on the staff check-in routes when hr is off', function (): void {
    $this->actingAs(adminPanelUser());

    setModules(['hr' => false]);
    $this->get(route('staff.checkin.scan', 'any-token'))->assertNotFound();
    $this->post(route('staff.checkin.store', 'any-token'))->assertNotFound();
    $this->post(route('staff.checkin.checkout', 'any-token'))->assertNotFound();
});

dataset('api module endpoints', [
    '/api/v1/products', '/api/v1/sales', '/api/v1/exercises', '/api/v1/classes',
    '/api/v1/bookings', '/api/v1/enquiries', '/api/v1/follow-ups',
]);

it('answers 404 on API module endpoints when their module is off', function (string $uri): void {
    setModules(array_fill_keys(Modules::KEYS, false));
    Sanctum::actingAs(adminPanelUser());

    $this->getJson($uri)->assertNotFound();
    $this->getJson('/api/v1/members')->assertOk();
})->with('api module endpoints');

it('tags every API module endpoint with its module middleware', function (): void {
    $expected = [
        '/api/v1/products' => 'shop', '/api/v1/sales' => 'shop', '/api/v1/exercises' => 'fitness',
        '/api/v1/classes' => 'classes', '/api/v1/bookings' => 'classes',
        '/api/v1/enquiries' => 'leads', '/api/v1/follow-ups' => 'leads',
    ];

    foreach ($expected as $uri => $module) {
        $route = app('router')->getRoutes()->match(Request::create($uri));

        expect($route->gatherMiddleware())->toContain('module:'.$module);
    }
});

it('skips the staff attendance and payroll schedules when hr is off', function (): void {
    $events = collect(app(Schedule::class)->events());
    $find = fn (string $name) => $events->first(fn ($event) => str_contains((string) $event->command, $name));

    setModules(['hr' => false]);
    expect($find('gym:staff-attendance')->filtersPass(app()))->toBeFalse()
        ->and($find('gym:payroll')->filtersPass(app()))->toBeFalse()
        ->and($find('gym:subscriptions')->filtersPass(app()))->toBeTrue();

    setModules(['hr' => true]);
    expect($find('gym:staff-attendance')->filtersPass(app()))->toBeTrue()
        ->and($find('gym:payroll')->filtersPass(app()))->toBeTrue();
});
