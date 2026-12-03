@extends('member.layouts.app')

@section('title', __('app.fitness.my_workout_plan'))
@section('inline_errors', '1')

@section('content')
    <x-member.page-header :title="__('app.fitness.my_workout_plan')"
        :subtitle="$plan ? $plan->name.', '.$plan->start_date->translatedFormat('d M Y') : null" />
    <x-member.fitness-tabs />

    @if (! $plan)
        <x-member.empty-state :title="__('app.fitness.no_workout_plan')" icon="dumbbell">
            <p class="text-sm text-zinc-600 dark:text-zinc-400">{{ __('app.member_ui.fitness.ask_staff') }}</p>
        </x-member.empty-state>
    @elseif (! $today)
        <x-member.empty-state :title="__('app.member_ui.fitness.no_days')" icon="dumbbell" />
    @else
        @php $scheduledToday = $today->day_number === $todayDayNumber; @endphp

        <div class="grid items-start gap-4 lg:grid-cols-5 lg:gap-6">
            <div class="space-y-4 lg:col-span-3">
                <x-member.card>
                    <x-member.badge :tone="$scheduledToday ? 'brand' : 'neutral'">
                        {{ $scheduledToday ? __('app.fitness.todays_workout') : __('app.member_ui.fitness.not_today') }}
                    </x-member.badge>
                    <h2 class="mt-2 font-[Archivo] text-xl font-extrabold">{{ $today->name ?? __('app.fitness.day').' '.$today->day_number }}</h2>
                    @include('member.fitness.exercises', ['day' => $today])
                </x-member.card>

                @foreach ($plan->days->reject(fn ($day) => $day->id === $today->id)->sortBy('day_number') as $day)
                    <details class="group rounded-2xl border border-zinc-200 bg-white dark:border-white/10 dark:bg-zinc-900">
                        <summary class="flex min-h-14 cursor-pointer list-none items-center justify-between gap-3 rounded-2xl px-4 focus-visible:outline-2 focus-visible:outline-brand-600 [&::-webkit-details-marker]:hidden">
                            <span class="font-semibold">{{ __('app.fitness.day') }} {{ $day->day_number }}@if ($day->name): {{ $day->name }}@endif</span>
                            <x-member.icon name="chevron-down" class="text-zinc-500 group-open:rotate-180" />
                        </summary>
                        <div class="px-4 pb-3">
                            @include('member.fitness.exercises', ['day' => $day])
                        </div>
                    </details>
                @endforeach
            </div>

            <x-member.card :title="__('app.fitness.log_workout')" class="lg:col-span-2">
                <form method="POST" action="{{ route('member.fitness.workout.log') }}" class="space-y-4" data-jf-form>
                    @csrf
                    <input type="hidden" name="plan_day_id" value="{{ $today->id }}">
                    <x-member.field name="duration_minutes" type="number" min="1" inputmode="numeric"
                        :label="__('app.fitness.duration_minutes')" :value="old('duration_minutes')" />
                    <x-member.field name="notes" as="textarea" rows="3" :label="__('app.fields.note')" :value="old('notes')" />
                    <x-member.button size="lg" class="w-full">{{ __('app.fitness.log_workout') }}</x-member.button>
                </form>
            </x-member.card>
        </div>
    @endif
@endsection
