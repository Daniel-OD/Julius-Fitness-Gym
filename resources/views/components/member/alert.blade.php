@props([
    'type' => 'success',
    'title' => null,
])

@php
    $types = [
        'success' => ['check', 'border-emerald-300 bg-emerald-50 text-emerald-900 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-200'],
        'error' => ['alert', 'border-red-300 bg-red-50 text-red-900 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-200'],
        'warning' => ['alert', 'border-amber-300 bg-amber-50 text-amber-950 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200'],
        'info' => ['alert', 'border-brand-200 bg-brand-50 text-brand-900 dark:border-brand-500/30 dark:bg-brand-500/10 dark:text-brand-100'],
    ];

    [$icon, $classes] = $types[$type] ?? $types['info'];
@endphp

<div role="{{ $type === 'error' ? 'alert' : 'status' }}"
    {{ $attributes->merge(['class' => 'flex gap-3 rounded-xl border px-4 py-3 text-sm '.$classes]) }}>
    <x-member.icon :name="$icon" class="mt-0.5" />
    <div class="min-w-0 space-y-1">
        @if ($title)
            <p class="font-semibold">{{ $title }}</p>
        @endif
        {{ $slot }}
    </div>
</div>
