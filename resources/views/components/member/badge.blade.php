@props(['tone' => 'neutral'])

@php
    $tones = [
        'green' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/15 dark:text-emerald-300',
        'amber' => 'bg-amber-100 text-amber-900 dark:bg-amber-500/15 dark:text-amber-300',
        'red' => 'bg-red-100 text-red-800 dark:bg-red-500/15 dark:text-red-300',
        'brand' => 'bg-brand-100 text-brand-900 dark:bg-brand-500/20 dark:text-brand-200',
        'neutral' => 'bg-zinc-200 text-zinc-700 dark:bg-white/10 dark:text-zinc-300',
    ];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold '.($tones[$tone] ?? $tones['neutral'])]) }}>{{ $slot }}</span>
