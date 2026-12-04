@php
    $dayKeys = ['sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday'];
    $weekEnd = $weekStart->copy()->addDays(6);
    $isCurrentWeek = now()->between($weekStart->copy()->startOfDay(), $weekEnd->copy()->endOfDay());
@endphp

@extends('member.layouts.app')

@section('title', __('app.classes.titles.weekly_schedule'))

@section('content')
    <x-member.page-header :title="__('app.classes.titles.weekly_schedule')" />
    <x-member.class-tabs />

    <div class="mb-4 flex items-center justify-between gap-2">
        <x-member.button :href="route('member.classes.index', ['week' => $prevWeek])" variant="secondary" :aria-label="__('app.member_ui.classes.previous_week')">
            <x-member.icon name="chevron-left" />
        </x-member.button>
        <div class="text-center">
            <p class="text-sm font-semibold">{{ $weekStart->translatedFormat('d M') }} – {{ $weekEnd->translatedFormat('d M Y') }}</p>
            @unless ($isCurrentWeek)
                <a href="{{ route('member.classes.index') }}"
                    class="inline-flex min-h-11 items-center text-sm font-semibold text-brand-800 underline underline-offset-4 dark:text-brand-300">{{ __('app.classes.actions.this_week') }}</a>
            @endunless
        </div>
        <x-member.button :href="route('member.classes.index', ['week' => $nextWeek])" variant="secondary" :aria-label="__('app.member_ui.classes.next_week')">
            <x-member.icon name="chevron-right" />
        </x-member.button>
    </div>

    <nav aria-label="{{ __('app.member_ui.classes.jump_to_day') }}" class="mb-5 grid grid-cols-7 gap-1">
        @foreach ($schedule as $dayIndex => $slots)
            @php
                $dayDate = $weekStart->copy()->addDays($dayIndex);
                $hasBooking = $slots->contains(fn ($slot): bool => $memberBookings->has($slot['date']->toDateString().'|'.$slot['schedule']->id));
            @endphp
            <a href="#day-{{ $dayIndex }}" aria-label="{{ $dayDate->translatedFormat('l d M') }}"
                @class([
                    'flex min-h-14 flex-col items-center justify-center rounded-xl border text-xs focus-visible:outline-2 focus-visible:outline-brand-600',
                    'border-brand-500 bg-brand-500 text-zinc-950' => $dayDate->isToday(),
                    'border-zinc-200 bg-white dark:border-white/10 dark:bg-zinc-900' => ! $dayDate->isToday(),
                    'opacity-60' => $dayDate->isPast() && ! $dayDate->isToday(),
                ])>
                <span>{{ $dayDate->translatedFormat('D') }}</span>
                <span class="text-base font-bold tabular-nums">{{ $dayDate->format('j') }}</span>
                <span @class(['h-1.5 w-1.5 rounded-full', 'bg-current' => $hasBooking, 'opacity-0' => ! $hasBooking]) aria-hidden="true"></span>
            </a>
        @endforeach
    </nav>

    <div class="space-y-5">
        @foreach ($schedule as $dayIndex => $slots)
            @php
                $dayDate = $weekStart->copy()->addDays($dayIndex);
                $isToday = $dayDate->isToday();
                $isPast = $dayDate->isPast() && ! $isToday;
                $nextDate = $dayDate->copy()->addDay();
                $endsPastDays = $isPast && ($loop->last || ! $nextDate->isPast() || $nextDate->isToday());
            @endphp
            {{-- Past days sit together in one collapsed block, so today is near the top. --}}
            @if ($isPast && $loop->first)
                <details class="group/past">
                    <summary class="flex min-h-11 cursor-pointer list-none items-center justify-between gap-3 rounded-lg focus-visible:outline-2 focus-visible:outline-brand-600 [&::-webkit-details-marker]:hidden">
                        <h2 class="text-base font-semibold text-zinc-600 dark:text-zinc-400">{{ __('app.member_ui.classes.past_days') }}</h2>
                        <x-member.icon name="chevron-down" class="text-zinc-500 group-open/past:rotate-180" />
                    </summary>
                    <div class="space-y-5 pl-3 pt-3">
            @endif
            <details id="day-{{ $dayIndex }}" class="group scroll-mt-20" @if (! $isPast) open @endif>
                <summary class="flex min-h-11 cursor-pointer list-none items-center justify-between gap-3 rounded-lg focus-visible:outline-2 focus-visible:outline-brand-600 [&::-webkit-details-marker]:hidden">
                    <h2 class="flex items-center gap-2 text-base font-semibold">
                        {{ __('app.classes.days.'.$dayKeys[$dayIndex]) }}, {{ $dayDate->translatedFormat('d M') }}
                        @if ($isToday)
                            <x-member.badge tone="brand">{{ __('app.member_ui.classes.today') }}</x-member.badge>
                        @endif
                    </h2>
                    <x-member.icon name="chevron-down" class="text-zinc-500 group-open:rotate-180" />
                </summary>

                @if ($slots->isEmpty())
                    <p class="py-2 text-sm text-zinc-600 dark:text-zinc-400">{{ __('app.classes.labels.no_classes') }}</p>
                @else
                    <ul class="mt-1 grid gap-3 md:grid-cols-2">
                        @foreach ($slots->sortBy(fn ($slot) => $slot['schedule']->start_time) as $slot)
                            @php
                                $classSchedule = $slot['schedule'];
                                $gymClass = $classSchedule->gymClass;
                                $dateStr = $slot['date']->toDateString();
                                $available = $slot['available_slots'];
                                $bookingId = $memberBookings->get($dateStr.'|'.$classSchedule->id);
                                $hasStarted = $slot['has_started'];
                                $isCovered = $coveredDates->get($dateStr, false);
                                $details = array_filter([
                                    $classSchedule->location,
                                    $gymClass->instructor?->name,
                                    $gymClass->duration_minutes ? $gymClass->duration_minutes.' '.__('app.classes.units.minutes') : null,
                                ]);
                            @endphp
                            <li class="rounded-2xl border border-l-4 border-zinc-200 bg-white p-4 dark:border-white/10 dark:bg-zinc-900"
                                style="border-left-color: {{ $gymClass->color ?? '#ff5a1f' }}">
                                <div class="flex items-start gap-4">
                                    <p class="font-[Archivo] text-xl font-extrabold tabular-nums">{{ substr($classSchedule->start_time, 0, 5) }}</p>
                                    <div class="min-w-0 flex-1">
                                        <h3 class="font-semibold">{{ $gymClass->name }}</h3>
                                        @if ($details)
                                            <p class="text-sm text-zinc-600 dark:text-zinc-400">{{ implode(', ', $details) }}</p>
                                        @endif
                                    </div>
                                </div>

                                <div class="mt-3 flex min-h-11 items-center justify-between gap-3">
                                    @if ($bookingId)
                                        <x-member.badge tone="green">{{ __('app.classes.labels.booked') }}</x-member.badge>
                                    @elseif ($available > 0)
                                        <x-member.badge :tone="$available <= 3 ? 'amber' : 'neutral'">{{ __('app.classes.labels.spots_left', ['count' => $available]) }}</x-member.badge>
                                    @else
                                        <x-member.badge tone="red">{{ __('app.classes.labels.full') }}</x-member.badge>
                                    @endif

                                    @if ($bookingId && $slot['date']->isFuture())
                                        <form method="POST" action="{{ route('member.classes.cancel', $bookingId) }}" data-jf-form>
                                            @csrf
                                            @method('DELETE')
                                            <x-member.button variant="danger"
                                                onclick="return confirm({{ Js::from(__('app.classes.labels.cancel_confirm')) }})">
                                                {{ __('app.member_ui.classes.cancel_booking') }}
                                            </x-member.button>
                                        </form>
                                    @elseif (! $bookingId && $hasStarted && ! $isPast)
                                        <p class="text-right text-sm text-zinc-600 dark:text-zinc-400">{{ __('app.member_ui.classes.booking_closed') }}</p>
                                    @elseif (! $bookingId && ! $hasStarted && ! $isCovered)
                                        <a href="{{ route('member.plans') }}"
                                            class="inline-flex min-h-11 items-center text-right text-sm font-semibold text-brand-800 underline underline-offset-4 dark:text-brand-300">{{ __('app.member_ui.classes.membership_needed') }}</a>
                                    @elseif (! $bookingId && ! $hasStarted && $available > 0)
                                        <form method="POST" action="{{ route('member.classes.book') }}" data-jf-form>
                                            @csrf
                                            <input type="hidden" name="schedule_id" value="{{ $classSchedule->id }}">
                                            <input type="hidden" name="date" value="{{ $dateStr }}">
                                            <x-member.button class="min-w-28" :aria-label="__('app.classes.actions.book').' '.$gymClass->name.', '.substr($classSchedule->start_time, 0, 5)">
                                                {{ __('app.classes.actions.book') }}
                                            </x-member.button>
                                        </form>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </details>
            @if ($endsPastDays)
                    </div>
                </details>
            @endif
        @endforeach
    </div>
@endsection
