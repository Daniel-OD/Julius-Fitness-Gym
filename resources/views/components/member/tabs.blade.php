@props([
    'items',
    'label',
])

<nav aria-label="{{ $label }}" class="mb-5 flex gap-1 rounded-2xl bg-zinc-200/80 p-1 dark:bg-white/5">
    @foreach ($items as $item)
        <a href="{{ $item['href'] }}" @if ($item['active']) aria-current="page" @endif
            @class([
                'flex min-h-11 flex-1 items-center justify-center rounded-xl px-2 py-2 text-center text-sm font-semibold leading-tight focus-visible:outline-2 focus-visible:outline-brand-600',
                'bg-white text-zinc-950 shadow-sm dark:bg-zinc-800 dark:text-white' => $item['active'],
                'text-zinc-700 hover:text-zinc-950 dark:text-zinc-400 dark:hover:text-white' => ! $item['active'],
            ])>{{ $item['label'] }}</a>
    @endforeach
</nav>
