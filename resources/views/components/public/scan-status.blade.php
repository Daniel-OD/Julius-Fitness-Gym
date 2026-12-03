@props([
    'tone',
    'message',
])

@php
    $tones = [
        'success' => ['ring' => 'ring-emerald-500/25 bg-emerald-600', 'text' => 'text-emerald-800 dark:text-emerald-300', 'path' => 'M20 6 9 17l-5-5'],
        'warning' => ['ring' => 'ring-amber-500/25 bg-amber-600', 'text' => 'text-amber-800 dark:text-amber-300', 'path' => 'M12 6v8m0 4h.01'],
        'danger' => ['ring' => 'ring-red-500/25 bg-red-600', 'text' => 'text-red-700 dark:text-red-400', 'path' => 'M18 6 6 18M6 6l12 12'],
    ];
    $style = $tones[$tone] ?? $tones['danger'];
@endphp

<div class="flex flex-col items-center" role="{{ $tone === 'success' ? 'status' : 'alert' }}" data-tone="{{ $tone }}">
    <div class="flex h-24 w-24 items-center justify-center rounded-full text-white ring-8 sm:h-28 sm:w-28 {{ $style['ring'] }}">
        <svg class="h-12 w-12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"
            stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="{{ $style['path'] }}" />
        </svg>
    </div>
    <h1 class="jf-display mt-6 text-balance text-2xl font-extrabold tracking-tight sm:text-3xl {{ $style['text'] }}">{{ $message }}</h1>
</div>
