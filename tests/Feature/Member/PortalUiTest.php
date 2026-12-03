<?php

use App\Enums\BookingStatus;
use App\Helpers\Helpers;
use App\Models\ClassBooking;
use App\Models\ClassSchedule;
use App\Models\GymClass;
use App\Models\Member;
use App\Models\Plan;
use App\Models\Product;
use App\Models\Subscription;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\withSession;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Carbon::setTestNow('2026-12-02 10:00:00');
});

function portalUiMember(int $daysLeft = 20): Member
{
    $member = Member::factory()->create(['password' => 'secret', 'email_verified_at' => now()]);

    Subscription::factory()->create([
        'member_id' => $member->id,
        'plan_id' => Plan::factory()->create(['name' => 'Premium Gold', 'status' => 'active'])->id,
        'start_date' => today()->subDays(10)->toDateString(),
        'end_date' => today()->addDays($daysLeft)->toDateString(),
        'status' => 'ongoing',
    ]);

    return $member;
}

function portalUiBooking(Member $member, Carbon $date, string $className, BookingStatus $status = BookingStatus::Booked): ClassBooking
{
    $schedule = ClassSchedule::factory()->create([
        'gym_class_id' => GymClass::factory()->create(['name' => $className, 'capacity' => 10, 'is_active' => true])->id,
        'day_of_week' => $date->dayOfWeek,
        'is_active' => true,
    ]);

    return ClassBooking::factory()->create([
        'member_id' => $member->id,
        'class_schedule_id' => $schedule->id,
        'booked_date' => $date->toDateString(),
        'status' => $status,
    ]);
}

it('renders every signed-in member screen', function (string $route): void {
    $member = portalUiMember();
    Product::factory()->create(['is_active' => true]);

    actingAs($member, 'member')
        ->get(route($route))
        ->assertOk()
        ->assertDontSee('app.member_ui.');
})->with([
    'member.dashboard',
    'member.qr.show',
    'member.plans',
    'member.classes.index',
    'member.classes.my-bookings',
    'member.shop.index',
    'member.shop.orders',
    'member.fitness.workout-plan',
    'member.fitness.nutrition-plan',
    'member.fitness.food-log',
    'member.password.edit',
]);

it('renders the signed-out screens', function (string $route): void {
    $this->get(route($route))
        ->assertOk()
        ->assertDontSee('app.member_ui.');
})->with(['member.login', 'member.register', 'member.password.request', 'member.set-password']);

it('translates the member navigation into Romanian', function (): void {
    $member = portalUiMember();

    withSession(['public.locale' => 'ro']);

    actingAs($member, 'member')
        ->get(route('member.dashboard'))
        ->assertOk()
        ->assertSee('Acasă')
        ->assertSee('Sari la conținut');
});

it('marks every booked class of a day and ignores cancelled bookings', function (): void {
    $member = portalUiMember();
    $date = today()->addDay();

    $first = portalUiBooking($member, $date, 'Morning Yoga');
    $second = portalUiBooking($member, $date, 'Evening Box');
    $cancelled = portalUiBooking($member, $date, 'Cancelled Spin', BookingStatus::Cancelled);

    $response = actingAs($member, 'member')->get(route('member.classes.index'))->assertOk();

    $response->assertSee(route('member.classes.cancel', $first), false)
        ->assertSee(route('member.classes.cancel', $second), false)
        ->assertDontSee(route('member.classes.cancel', $cancelled), false);

    expect($response->viewData('memberBookings'))->toHaveCount(2);
});

it('does not offer to cancel a booking for today', function (): void {
    $member = portalUiMember();
    $booking = portalUiBooking($member, today(), 'Today HIIT');

    actingAs($member, 'member')
        ->get(route('member.classes.my-bookings'))
        ->assertOk()
        ->assertSee('Today HIIT')
        ->assertDontSee(route('member.classes.cancel', $booking), false);
});

it('shows the next booked class on the dashboard', function (): void {
    $member = portalUiMember();
    portalUiBooking($member, today()->addDays(4), 'Later Pilates');
    portalUiBooking($member, today()->addDays(2), 'Sooner Spinning');

    actingAs($member, 'member')
        ->get(route('member.dashboard'))
        ->assertOk()
        ->assertSee('Sooner Spinning')
        ->assertDontSee('Later Pilates');
});

it('offers renewal on the dashboard only when the membership is ending', function (int $daysLeft, bool $offered): void {
    $member = portalUiMember($daysLeft);

    $response = actingAs($member, 'member')->get(route('member.dashboard'))->assertOk();

    $offered
        ? $response->assertSee(__('app.member_ui.dashboard.renew'))
        : $response->assertDontSee(__('app.member_ui.dashboard.renew'));
})->with([
    'ending soon' => [3, true],
    'plenty left' => [30, false],
]);

it('tells the member when a new plan will start while a membership is running', function (): void {
    $member = portalUiMember();

    actingAs($member, 'member')
        ->get(route('member.plans'))
        ->assertOk()
        ->assertSee(__('app.member_ui.plans.active_notice', [
            'date' => today()->addDays(20)->translatedFormat('d M Y'),
            'start' => today()->addDays(21)->translatedFormat('d M Y'),
        ]));
});

it('shows the cart total in the shop', function (): void {
    $member = portalUiMember();
    $product = Product::factory()->create(['is_active' => true, 'track_stock' => false, 'price' => 12.5]);

    actingAs($member, 'member')
        ->withSession(['member_shop_cart' => [$product->id => 3]])
        ->get(route('member.shop.index'))
        ->assertOk()
        ->assertSee(Helpers::formatCurrency(37.5))
        ->assertSee(__('app.shop.checkout'));
});
