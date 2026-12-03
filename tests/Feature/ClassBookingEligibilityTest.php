<?php

use App\Models\ClassBooking;
use App\Models\ClassSchedule;
use App\Models\GymClass;
use App\Models\Member;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Classes\ClassBookingService;
use App\Support\AppConfig;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;

beforeEach(function (): void {
    // A Thursday morning.
    Carbon::setTestNow(Carbon::parse('2026-12-03 10:00:00', AppConfig::timezone()));
});

afterEach(function (): void {
    Carbon::setTestNow();
});

function eligibilitySchedule(string $startTime = '18:00:00'): ClassSchedule
{
    return ClassSchedule::factory()->create([
        'gym_class_id' => GymClass::factory()->create(['capacity' => 10, 'is_active' => true])->id,
        'day_of_week' => Carbon::THURSDAY,
        'start_time' => $startTime,
        'is_active' => true,
    ]);
}

function eligibilityMember(?string $end = '2026-12-05', string $status = 'ongoing', array $attributes = []): Member
{
    $member = Member::factory()->create(['email_verified_at' => now(), ...$attributes]);

    if ($end !== null) {
        Subscription::factory()->create([
            'member_id' => $member->id,
            'start_date' => '2026-11-01',
            'end_date' => $end,
            'status' => $status,
        ]);
    }

    return $member;
}

it('refuses a booking in the portal without a subscription covering the class date', function (?string $end, string $status, string $date): void {
    $member = eligibilityMember($end, $status);

    $this->actingAs($member, 'member')
        ->post(route('member.classes.book'), ['schedule_id' => eligibilitySchedule()->id, 'date' => $date])
        ->assertSessionHasErrors(['date' => __('app.classes.errors.no_membership')]);

    expect(ClassBooking::query()->count())->toBe(0);
})->with([
    'no subscription' => [null, 'ongoing', '2026-12-03'],
    'ends before the class' => ['2026-12-05', 'ongoing', '2026-12-10'],
    'unpaid' => ['2026-12-30', 'pending_payment', '2026-12-03'],
    'cancelled' => ['2026-12-30', 'cancelled', '2026-12-03'],
]);

it('books a class later the same day', function (): void {
    $this->actingAs(eligibilityMember(), 'member')
        ->post(route('member.classes.book'), ['schedule_id' => eligibilitySchedule()->id, 'date' => '2026-12-03'])
        ->assertSessionHasNoErrors();

    expect(ClassBooking::query()->count())->toBe(1);
});

it('closes booking once the class has started', function (string $startTime): void {
    $this->actingAs(eligibilityMember(), 'member')
        ->post(route('member.classes.book'), ['schedule_id' => eligibilitySchedule($startTime)->id, 'date' => '2026-12-03'])
        ->assertSessionHasErrors(['date' => __('app.classes.errors.class_started')]);
})->with(['starting now' => '10:00:00', 'started earlier' => '07:00:00']);

it('applies both rules to the API', function (): void {
    $user = User::factory()->create();
    eligibilityMember(null, attributes: ['user_id' => $user->id]);
    Sanctum::actingAs($user);
    $schedule = eligibilitySchedule();

    $this->postJson('/api/v1/bookings', ['schedule_id' => $schedule->id, 'date' => '2026-12-03'])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['date' => __('app.classes.errors.no_membership')]);

    $this->postJson('/api/v1/bookings', ['schedule_id' => eligibilitySchedule('07:00:00')->id, 'date' => '2026-12-03'])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['date' => __('app.classes.errors.class_started')]);
});

it('explains on the schedule why a class cannot be booked', function (): void {
    eligibilitySchedule('07:00:00');
    eligibilitySchedule('18:00:00');

    $this->actingAs(eligibilityMember(null), 'member')
        ->get(route('member.classes.index'))
        ->assertOk()
        ->assertSee(__('app.member_ui.classes.booking_closed'))
        ->assertSee(__('app.member_ui.classes.membership_needed'))
        ->assertDontSee('name="schedule_id"', false);
});

it('reports a started class in the weekly schedule', function (): void {
    eligibilitySchedule('07:00:00');

    $week = app(ClassBookingService::class)->getWeeklySchedule(now()->startOfWeek(Carbon::SUNDAY));

    expect($week->get(Carbon::THURSDAY)->first()['has_started'])->toBeTrue();
});
