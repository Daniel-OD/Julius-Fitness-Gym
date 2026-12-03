@props([
    'title',
    'subtitle' => null,
])

<header {{ $attributes->merge(['class' => 'mb-5 flex flex-wrap items-end justify-between gap-3']) }}>
    <div class="min-w-0">
        <h1 class="font-[Archivo] text-2xl font-extrabold tracking-tight text-zinc-950 dark:text-white sm:text-3xl">{{ $title }}</h1>
        @if ($subtitle)
            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">{{ $subtitle }}</p>
        @endif
    </div>
    {{ $slot }}
</header>
