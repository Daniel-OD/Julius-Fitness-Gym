@props([
    'heading' => null,
    'intro' => null,
])

<x-layouts.minimal :title="($heading ? $heading.' · ' : '').config('app.name')">
    @push('head')
        <meta name="robots" content="noindex">
    @endpush

    <main class="mx-auto flex w-full max-w-md flex-1 flex-col justify-center">
        <div class="rounded-3xl border border-zinc-200 bg-white p-6 shadow-sm sm:p-8 dark:border-white/10 dark:bg-zinc-950">
            <x-application-mark class="mx-auto h-14 w-14" />

            @if ($heading)
                <h1 class="jf-display mt-4 text-center text-2xl font-extrabold tracking-tight text-zinc-900 dark:text-white">{{ $heading }}</h1>
            @endif

            @if ($intro)
                <p class="mt-2 text-center text-sm leading-relaxed text-zinc-600 dark:text-zinc-400">{{ $intro }}</p>
            @endif

            <div class="mt-6">
                {{ $slot }}
            </div>
        </div>

        <a href="{{ url('/') }}" class="mx-auto mt-4 inline-flex min-h-11 items-center text-sm font-medium text-zinc-600 underline underline-offset-4 hover:text-zinc-900 dark:text-zinc-400 dark:hover:text-white">
            {{ __('app.auth_pages.back_to_site') }}
        </a>
    </main>
</x-layouts.minimal>
