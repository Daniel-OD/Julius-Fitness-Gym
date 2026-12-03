<?php

use App\Models\ClassBooking;
use App\Models\ClassSchedule;
use App\Models\GymClass;
use App\Models\User;
use Illuminate\Support\Carbon;

afterEach(function (): void {
    Carbon::setTestNow();
});

it('homepage lists active classes per day with their remaining places', function (): void {
    Carbon::setTestNow('2026-06-17 10:00:00');

    $instructor = User::factory()->create(['name' => 'Coach Marin']);
    $class = GymClass::factory()->create(['name' => 'Kettlebell Flow', 'capacity' => 10, 'instructor_id' => $instructor->id]);
    $schedule = ClassSchedule::factory()->for($class)->forDay(3)->create(['start_time' => '07:30:00']);
    ClassBooking::factory()->for($schedule, 'schedule')->create(['booked_date' => '2026-06-17']);
    ClassBooking::factory()->for($schedule, 'schedule')->cancelled()->create(['booked_date' => '2026-06-17']);

    $response = $this->get('/')
        ->assertOk()
        ->assertSee('Kettlebell Flow')
        ->assertSee('07:30')
        ->assertSee('Coach Marin');

    $slots = $response->viewData('gymSchedule')->get(3);

    expect($slots)->toHaveCount(1)
        ->and($slots[0]['available'])->toBe(9);
});
