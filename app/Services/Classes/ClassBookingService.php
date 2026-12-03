<?php

namespace App\Services\Classes;

use App\Enums\BookingStatus;
use App\Models\ClassBooking;
use App\Models\ClassSchedule;
use App\Models\Member;
use App\Services\Members\MemberStatusSyncService;
use App\Support\AppConfig;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ClassBookingService
{
    /**
     * Book a member into a class schedule on a specific date.
     *
     * @throws ValidationException
     */
    public function book(Member $member, ClassSchedule $schedule, Carbon $date): ClassBooking
    {
        return DB::transaction(function () use ($member, $schedule, $date): ClassBooking {
            $gymClass = $schedule->gymClass()->lockForUpdate()->first();

            if (! $gymClass || ! $gymClass->is_active) {
                throw ValidationException::withMessages([
                    'schedule' => [__('app.classes.errors.class_inactive')],
                ]);
            }

            if (! $schedule->is_active) {
                throw ValidationException::withMessages([
                    'schedule' => [__('app.classes.errors.schedule_inactive')],
                ]);
            }

            if ($schedule->day_of_week !== $date->dayOfWeek) {
                throw ValidationException::withMessages([
                    'date' => [__('app.classes.errors.date_mismatch')],
                ]);
            }

            if ($this->hasStarted($schedule, $date)) {
                throw ValidationException::withMessages([
                    'date' => [__('app.classes.errors.class_started')],
                ]);
            }

            if (! $this->hasMembershipOn($member, $date)) {
                throw ValidationException::withMessages([
                    'date' => [__('app.classes.errors.no_membership')],
                ]);
            }

            $alreadyBooked = ClassBooking::query()
                ->where('member_id', $member->id)
                ->where('class_schedule_id', $schedule->id)
                ->whereDate('booked_date', $date)
                ->whereNot('status', BookingStatus::Cancelled)
                ->exists();

            if ($alreadyBooked) {
                throw ValidationException::withMessages([
                    'schedule' => [__('app.classes.errors.already_booked')],
                ]);
            }

            $booked = ClassBooking::query()
                ->where('class_schedule_id', $schedule->id)
                ->whereDate('booked_date', $date)
                ->whereNot('status', BookingStatus::Cancelled)
                ->count();

            if ($booked >= $gymClass->capacity) {
                throw ValidationException::withMessages([
                    'schedule' => [__('app.classes.errors.class_full')],
                ]);
            }

            // A cancelled or deleted booking still occupies the unique
            // (member, schedule, date) slot, so it is revived instead.
            $previous = ClassBooking::withTrashed()
                ->where('member_id', $member->id)
                ->where('class_schedule_id', $schedule->id)
                ->whereDate('booked_date', $date)
                ->first();

            if ($previous !== null) {
                if ($previous->trashed()) {
                    $previous->restore();
                }

                $previous->update(['status' => BookingStatus::Booked]);

                return $previous;
            }

            return ClassBooking::query()->create([
                'member_id' => $member->id,
                'class_schedule_id' => $schedule->id,
                'booked_date' => $date->toDateString(),
                'status' => BookingStatus::Booked,
            ]);
        });
    }

    /**
     * Whether the class held on that date has already begun, which closes booking.
     */
    public function hasStarted(ClassSchedule $schedule, Carbon $date): bool
    {
        $startsAt = Carbon::parse($date->toDateString().' '.$schedule->start_time, AppConfig::timezone());

        return $startsAt->lte(Carbon::now(AppConfig::timezone()));
    }

    /**
     * Whether the member holds a paid subscription covering the class date.
     */
    public function hasMembershipOn(Member $member, Carbon $date): bool
    {
        return $member->subscriptions()
            ->whereDate('start_date', '<=', $date->toDateString())
            ->whereDate('end_date', '>=', $date->toDateString())
            ->whereNotIn('status', MemberStatusSyncService::NON_QUALIFYING_STATUSES)
            ->exists();
    }

    /**
     * Cancel a booking. Members can only cancel upcoming bookings.
     *
     * @throws ValidationException
     */
    public function cancel(ClassBooking $booking, bool $allowPast = false): void
    {
        if (! $allowPast && $booking->booked_date->lt(today())) {
            throw ValidationException::withMessages([
                'booking' => [__('app.classes.errors.cannot_cancel_past')],
            ]);
        }

        if ($booking->status === BookingStatus::Cancelled) {
            throw ValidationException::withMessages([
                'booking' => [__('app.classes.errors.already_cancelled')],
            ]);
        }

        $booking->update(['status' => BookingStatus::Cancelled]);
    }

    /**
     * Get the weekly schedule grouped by day_of_week (0-6), enriched with available slot counts.
     *
     * @return Collection<int, mixed>
     */
    public function getWeeklySchedule(Carbon $weekStart): Collection
    {
        $weekEnd = $weekStart->copy()->endOfWeek(Carbon::SATURDAY);

        $schedules = ClassSchedule::query()
            ->with(['gymClass.instructor'])
            ->where('is_active', true)
            ->whereHas('gymClass', fn ($q) => $q->where('is_active', true))
            ->get();

        return collect(range(0, 6))->mapWithKeys(function (int $day) use ($schedules, $weekStart): array {
            $date = $weekStart->copy()->startOfWeek(Carbon::SUNDAY)->addDays($day);
            if ($date->lt($weekStart)) {
                $date->addWeek();
            }

            $daySchedules = $schedules->where('day_of_week', $day)->map(function (ClassSchedule $schedule) use ($date): array {
                return [
                    'schedule' => $schedule,
                    'date' => $date->copy(),
                    'available_slots' => $this->getAvailableSlots($schedule, $date),
                    'has_started' => $this->hasStarted($schedule, $date),
                ];
            })->values();

            return [$day => $daySchedules];
        });
    }

    /**
     * Return number of available slots for a schedule on a given date.
     */
    public function getAvailableSlots(ClassSchedule $schedule, Carbon $date): int
    {
        $gymClass = $schedule->gymClass;

        if (! $gymClass) {
            return 0;
        }

        $booked = ClassBooking::query()
            ->where('class_schedule_id', $schedule->id)
            ->whereDate('booked_date', $date)
            ->whereNot('status', BookingStatus::Cancelled)
            ->count();

        return max(0, $gymClass->capacity - $booked);
    }
}
