@php
    \App\Support\AppLocale::apply();
@endphp

<x-layouts.minimal :title="__('Not Found')">
    <div class="flex flex-1 flex-col items-center justify-center py-16 text-center">
        <p class="text-sm font-semibold text-zinc-600 dark:text-zinc-400">404</p>
        <h1 class="mt-3 text-2xl font-bold tracking-tight">{{ __('Not Found') }}</h1>
        <a href="{{ url('/') }}"
            class="mt-8 inline-flex min-h-11 items-center rounded-full bg-brand-500 px-6 text-sm font-semibold text-zinc-950 hover:bg-brand-400">
            {{ __('Back to the home page') }}
        </a>
    </div>
</x-layouts.minimal>
