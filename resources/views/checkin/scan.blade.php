@php
    $tone = match ($status) {
        'success', 'checkout_success' => 'success',
        'grace_entry', 'rate_limited', 'already_present' => 'warning',
        default => 'danger',
    };
    $autoReturn = $status !== 'already_present';
@endphp

@push('head')
    <meta name="robots" content="noindex">
    @if ($autoReturn)
        <meta http-equiv="refresh" content="5;url={{ route('home') }}">
    @endif
@endpush

<x-layouts.minimal :title="__('app.checkin.title') . ' · ' . config('app.name')">
    <main class="flex flex-1 flex-col items-center justify-center py-6 text-center sm:py-10">
        @if (session('success'))
            <p class="mb-6 w-full max-w-sm rounded-xl border border-emerald-500/30 bg-emerald-500/10 p-3 text-sm font-medium text-emerald-800 dark:text-emerald-300">
                {{ session('success') }}
            </p>
        @endif

        @if ($errors?->any())
            <p role="alert" class="mb-6 w-full max-w-sm rounded-xl border border-red-500/30 bg-red-500/10 p-3 text-sm font-medium text-red-700 dark:text-red-300">
                {{ $errors->first() }}
            </p>
        @endif

        <x-public.scan-status :tone="$tone" :message="$message" />

        @if ($member)
            <p class="mt-4 text-3xl font-bold tracking-tight text-zinc-900 dark:text-white">
                {{ $member->name }}
            </p>
        @endif

        @if ($checkIn?->checked_in_at)
            <p class="mt-2 text-base text-zinc-600 dark:text-zinc-400">
                {{ __('app.checkin.checked_in_at', [
                    'time' => $checkIn->checked_in_at->timezone(config('app.timezone'))->format('H:i'),
                ]) }}
            </p>
        @endif

        @if ($member && ($subscription?->plan || $subscription?->end_date))
            <dl class="mt-8 grid w-full max-w-sm gap-3 rounded-2xl border border-zinc-200 bg-white p-4 text-left dark:border-white/10 dark:bg-zinc-950">
                @if ($subscription->plan)
                    <div class="flex items-baseline justify-between gap-4">
                        <dt class="text-sm text-zinc-600 dark:text-zinc-400">{{ __('app.resources.plans.singular') }}</dt>
                        <dd class="text-right font-semibold text-zinc-900 dark:text-white">{{ $subscription->plan->name }}</dd>
                    </div>
                @endif
                @if ($subscription->end_date)
                    <div class="flex items-baseline justify-between gap-4">
                        <dt class="text-sm text-zinc-600 dark:text-zinc-400">{{ __('app.fields.end_date') }}</dt>
                        <dd class="text-right font-semibold text-zinc-900 dark:text-white">{{ $subscription->end_date->translatedFormat('d M Y') }}</dd>
                    </div>
                @endif
            </dl>
        @endif

        @if (($canCheckout ?? false) && filled($qrToken ?? null))
            <form method="POST" action="{{ route('checkin.checkout', $qrToken) }}" class="mt-8 w-full max-w-sm" data-jf-form>
                @csrf
                <x-ui.button type="submit" variant="primary" size="lg" class="w-full min-h-14! text-lg">
                    {{ __('app.checkin.checkout') }}
                </x-ui.button>
            </form>
        @endif

        @if ($autoReturn)
            <p class="mt-10 text-sm text-zinc-600 dark:text-zinc-400">{{ __('app.checkin.redirect_hint') }}</p>
        @endif

        <a href="{{ route('home') }}" class="mt-4 inline-flex min-h-11 items-center text-sm font-medium text-zinc-600 underline underline-offset-4 dark:text-zinc-400">
            {{ __('app.scan_screens.back_home') }}
        </a>
    </main>
</x-layouts.minimal>
