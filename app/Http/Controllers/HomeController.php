<?php

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use App\Enums\Status;
use App\Models\ClassBooking;
use App\Models\ClassSchedule;
use App\Models\Plan;
use App\Models\Service;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $plans = Plan::query()
            ->where('status', Status::Active)
            ->orderBy('amount')
            ->get();

        $highlightPlanId = null;

        if ($plans->count() >= 2) {
            $highlightPlanId = $plans->get((int) floor($plans->count() / 2))?->id;
        }

        $services = Service::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $weekStart = Carbon::now()->startOfWeek(Carbon::SUNDAY);
        $weekEnd = $weekStart->copy()->addDays(6);

        $gymSchedule = ClassSchedule::query()
            ->with(['gymClass.instructor'])
            ->where('is_active', true)
            ->whereHas('gymClass', fn ($q) => $q->where('is_active', true))
            ->get()
            ->groupBy('day_of_week')
            ->map(fn (EloquentCollection $schedules): array => $schedules
                ->map(fn (ClassSchedule $schedule): array => $this->scheduleSlot($schedule, $weekStart, $weekEnd))
                ->values()
                ->all())
            ->toBase();

        return view('home', [
            'plans' => $plans,
            'highlightPlanId' => $highlightPlanId,
            'services' => $services,
            'gymSchedule' => $gymSchedule,
        ]);
    }

    /**
     * @return array{name: string, color: string, instructor: string|null, start_time: string, location: string|null, capacity: int, available: int}
     */
    private function scheduleSlot(ClassSchedule $schedule, Carbon $weekStart, Carbon $weekEnd): array
    {
        $booked = ClassBooking::query()
            ->where('class_schedule_id', $schedule->id)
            ->whereBetween('booked_date', [$weekStart->toDateString(), $weekEnd->toDateString()])
            ->whereNot('status', BookingStatus::Cancelled)
            ->count();

        return [
            'name' => $schedule->gymClass->name,
            'color' => $schedule->gymClass->color,
            'instructor' => $schedule->gymClass->instructor?->name,
            'start_time' => substr($schedule->start_time, 0, 5),
            'location' => $schedule->location,
            'capacity' => $schedule->gymClass->capacity,
            'available' => $schedule->gymClass->capacity - $booked,
        ];
    }
}
