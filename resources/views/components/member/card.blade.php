@props([
    'title' => null,
])

<section {{ $attributes->merge(['class' => 'rounded-2xl border border-zinc-200 bg-white p-4 dark:border-white/10 dark:bg-zinc-900 sm:p-5']) }}>
    @if ($title)
        <div class="mb-3 flex items-center justify-between gap-4">
            <h2 class="text-base font-semibold text-zinc-900 dark:text-white">{{ $title }}</h2>
            {{ $action ?? '' }}
        </div>
    @endif

    {{ $slot }}
</section>
