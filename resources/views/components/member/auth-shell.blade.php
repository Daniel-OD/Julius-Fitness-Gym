@props([
    'title',
    'heading',
    'intro' => null,
])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full motion-safe:scroll-smooth">

<head>
    <x-layouts.partials.head-meta :title="$title" follow-device-theme />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body {{ $attributes->class('jf-min-h-screen bg-zinc-100 font-sans text-zinc-900 antialiased dark:bg-black dark:text-white') }}>
    <div class="jf-safe-x jf-safe-b mx-auto flex w-full max-w-md flex-col px-4 py-4 sm:py-8">
        <header class="flex flex-wrap items-center justify-between gap-3">
            <x-member.brand :href="url('/')" />
            <x-member.preferences />
        </header>

        <main class="mt-8">
            <h1 class="font-[Archivo] text-3xl font-extrabold tracking-tight text-zinc-950 dark:text-white">{{ $heading }}</h1>
            @if ($intro)
                <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-400">{{ $intro }}</p>
            @endif

            <div class="mt-6 space-y-5 rounded-2xl border border-zinc-200 bg-white p-5 dark:border-white/10 dark:bg-zinc-900 sm:p-6">
                {{ $slot }}
            </div>

            @isset($footer)
                <div class="mt-4 flex justify-center">{{ $footer }}</div>
            @endisset
        </main>
    </div>
</body>

</html>
