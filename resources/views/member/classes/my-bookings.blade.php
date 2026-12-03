@extends('member.layouts.app')

@section('title', __('app.classes.titles.my_bookings'))

@section('content')
    <x-member.page-header :title="__('app.classes.titles.my_bookings')" :subtitle="__('app.classes.labels.upcoming_only')" />
    <x-member.class-tabs />

    @if ($bookings->isEmpty())
        <x-member.empty-state :title="__('app.classes.labels.no_upcoming_bookings')" icon="calendar">
            <x-member.button :href="route('member.classes.index')">{{ __('app.classes.actions.browse_classes') }}</x-member.button>
        </x-member.empty-state>
    @else
        <ul class="grid gap-3 md:grid-cols-2">
            @foreach ($bookings as $booking)
                @php
                    $gymClass = $booking->schedule->gymClass;
                    $details = array_filter([$booking->schedule->location, $gymClass->instructor?->name]);
                @endphp
                <li class="flex gap-4 rounded-2xl border border-l-4 border-zinc-200 bg-white p-4 dark:border-white/10 dark:bg-zinc-900"
                    style="border-left-color: {{ $gymClass->color ?? '#ff5a1f' }}">
                    <div class="w-14 shrink-0 text-center">
                        <p class="text-xs text-zinc-600 dark:text-zinc-400">{{ $booking->booked_date->translatedFormat('D') }}</p>
                        <p class="font-[Archivo] text-2xl font-black leading-tight tabular-nums">{{ $booking->booked_date->format('j') }}</p>
                        <p class="text-xs text-zinc-600 dark:text-zinc-400">{{ $booking->booked_date->translatedFormat('M') }}</p>
                    </div>
                    <div class="min-w-0 flex-1">
                        <h2 class="font-semibold">{{ $gymClass->name }}</h2>
                        <p class="text-sm font-semibold tabular-nums">{{ substr($booking->schedule->start_time, 0, 5) }}</p>
                        @if ($details)
                            <p class="text-sm text-zinc-600 dark:text-zinc-400">{{ implode(', ', $details) }}</p>
                        @endif
                        <div class="mt-3 flex flex-wrap items-center justify-between gap-2">
                            <x-member.badge :tone="$booking->status->value === 'attended' ? 'green' : 'neutral'">{{ $booking->status->getLabel() }}</x-member.badge>
                            {{-- The booking service only cancels dates after today. --}}
                            @if ($booking->status->value === 'booked' && $booking->booked_date->isFuture())
                                <form method="POST" action="{{ route('member.classes.cancel', $booking) }}" data-jf-form>
                                    @csrf
                                    @method('DELETE')
                                    <x-member.button variant="danger"
                                        onclick="return confirm({{ Js::from(__('app.classes.labels.cancel_confirm')) }})">
                                        {{ __('app.member_ui.classes.cancel_booking') }}
                                    </x-member.button>
                                </form>
                            @endif
                        </div>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
@endsection
