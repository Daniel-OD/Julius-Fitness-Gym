@props([
    'inline' => false,
])

@php
    use App\Support\PublicLocale;

    $currentLocale = app()->getLocale();
    $options = PublicLocale::options();
    $label = __('public.site.language', ['language' => __('public.locales.'.$currentLocale)]);
@endphp

@if ($inline)
    <ul class="grid grid-cols-2 gap-2" aria-label="{{ $label }}">
        @foreach ($options as $option)
            <li>
                <a href="{{ route('public.locale', $option['code']) }}" hreflang="{{ $option['code'] }}"
                    lang="{{ $option['code'] }}" @if ($option['code'] === $currentLocale) aria-current="true" @endif
                    @class([
                        'flex min-h-11 items-center gap-2 rounded-xl border px-3 text-sm font-medium',
                        'border-brand-500/60 bg-brand-500/10 text-zinc-900 dark:text-white' => $option['code'] === $currentLocale,
                        'border-zinc-200 text-zinc-700 dark:border-white/10 dark:text-white/75' => $option['code'] !== $currentLocale,
                    ])>
                    <span aria-hidden="true">{{ $option['flag'] }}</span>
                    <span>{{ $option['label'] }}</span>
                </a>
            </li>
        @endforeach
    </ul>
@else
    <div x-data="{ open: false }" class="relative" @keydown.escape="open = false">
        <button type="button" @click="open = !open"
            class="inline-flex min-h-9 items-center gap-1.5 rounded-full border border-zinc-200 px-2.5 py-1.5 text-xs font-medium text-zinc-700 transition-colors hover:bg-zinc-100 dark:border-white/15 dark:text-white/80 dark:hover:bg-white/5"
            :aria-expanded="open" aria-expanded="false" aria-label="{{ $label }}">
            <span class="text-base leading-none" aria-hidden="true">{{ PublicLocale::flag($currentLocale) }}</span>
            <svg class="h-3.5 w-3.5 transition-transform" :class="open && 'rotate-180'" viewBox="0 0 24 24" fill="none"
                stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                <path d="m6 9 6 6 6-6" />
            </svg>
        </button>

        <ul x-show="open" x-cloak @click.outside="open = false"
            class="absolute right-0 z-50 mt-2 min-w-[10rem] overflow-hidden rounded-2xl border border-zinc-200 bg-white py-1 shadow-xl dark:border-white/10 dark:bg-black/95 dark:shadow-none dark:backdrop-blur-xl">
            @foreach ($options as $option)
                <li>
                    <a href="{{ route('public.locale', $option['code']) }}" hreflang="{{ $option['code'] }}"
                        lang="{{ $option['code'] }}" @if ($option['code'] === $currentLocale) aria-current="true" @endif
                        @class([
                            'flex items-center gap-2.5 px-3 py-2.5 text-sm transition-colors hover:bg-zinc-50 dark:hover:bg-white/10',
                            'bg-zinc-100 font-semibold text-zinc-900 dark:bg-white/5 dark:text-white' => $option['code'] === $currentLocale,
                            'text-zinc-600 dark:text-white/75' => $option['code'] !== $currentLocale,
                        ])>
                        <span class="text-base leading-none" aria-hidden="true">{{ $option['flag'] }}</span>
                        <span>{{ $option['label'] }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </div>
@endif
