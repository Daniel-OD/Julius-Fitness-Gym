@php
    $tone = match ($status) {
        'success', 'checkout_success' => 'success',
        'ready', 'already_checked_in', 'rate_limited' => 'warning',
        default => 'danger',
    };
    $autoReturn = ! in_array($status, ['ready', 'already_checked_in'], true);
@endphp

@push('head')
    <meta name="robots" content="noindex">
    @if ($autoReturn)
        <meta http-equiv="refresh" content="5;url={{ route('home') }}">
    @endif
@endpush

<x-layouts.minimal :title="__('app.hr.checkin.title') . ' · ' . config('app.name')">
    <main class="flex flex-1 flex-col items-center justify-center py-6 text-center sm:py-10">
        <p class="mb-6 text-sm font-semibold text-zinc-600 dark:text-zinc-400">{{ __('app.hr.checkin.title') }}</p>

        <x-public.scan-status :tone="$tone" :message="$message" />

        @if ($user)
            <p class="mt-4 text-3xl font-bold tracking-tight text-zinc-900 dark:text-white">{{ $user->name }}</p>
            @if ($profile?->employee_code)
                <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">{{ $profile->employee_code }}</p>
            @endif
        @endif

        @if (($canCheckin ?? false) && filled($token ?? null))
            <form method="POST" action="{{ route('staff.checkin.store', $token) }}" class="mt-8 w-full max-w-sm" data-jf-form>
                @csrf
                <x-ui.button type="submit" variant="primary" size="lg" class="w-full min-h-14! text-lg">
                    {{ __('app.hr.checkin.check_in') }}
                </x-ui.button>
            </form>
        @endif

        @if (($canCheckout ?? false) && filled($token ?? null))
            <form method="POST" action="{{ route('staff.checkin.checkout', $token) }}" class="mt-8 w-full max-w-sm" data-jf-form>
                @csrf
                <x-ui.button type="submit" variant="primary" size="lg" class="w-full min-h-14! text-lg">
                    {{ __('app.hr.checkin.checkout') }}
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
