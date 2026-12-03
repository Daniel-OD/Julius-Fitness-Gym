@props([
    'name',
    'label',
    'type' => 'text',
    'as' => 'input',
    'value' => null,
    'hint' => null,
    'id' => null,
    'showError' => true,
])

@php
    $id ??= $name;
    $error = $showError ? $errors->first($name) : '';
    $describedBy = trim(($hint ? "{$id}-hint " : '').($error ? "{$id}-error" : ''));
    $isPassword = $type === 'password';

    $control = $attributes->except('class')->class([
        'block w-full min-h-12 rounded-xl border bg-white px-4 py-2.5 text-base text-zinc-950 placeholder-zinc-500 focus:outline-2 focus:outline-offset-0 focus:outline-brand-600 read-only:bg-zinc-100 dark:bg-zinc-950 dark:text-white dark:read-only:bg-white/5 dark:[color-scheme:dark]',
        'border-zinc-300 dark:border-white/15' => ! $error,
        'border-red-600 dark:border-red-400' => (bool) $error,
        'pr-24' => $isPassword,
    ])->merge([
        'id' => $id,
        'name' => $name,
        'aria-invalid' => $error ? 'true' : null,
        'aria-describedby' => $describedBy ?: null,
    ]);
@endphp

<div {{ $attributes->only('class') }}>
    <label for="{{ $id }}" class="mb-1.5 block text-sm font-medium text-zinc-800 dark:text-zinc-200">{{ $label }}</label>

    @if ($as === 'select')
        <select {{ $control }}>{{ $slot }}</select>
    @elseif ($as === 'textarea')
        <textarea {{ $control }}>{{ $value }}</textarea>
    @elseif ($isPassword)
        <div class="relative" x-data="{ shown: false }">
            <input type="password" :type="shown ? 'text' : 'password'" {{ $control }}>
            <button type="button" x-cloak @click="shown = ! shown" :aria-pressed="shown.toString()"
                aria-controls="{{ $id }}"
                class="absolute inset-y-1 right-1 min-w-20 rounded-lg px-2 text-xs font-semibold text-zinc-700 hover:bg-zinc-100 focus-visible:outline-2 focus-visible:outline-brand-600 dark:text-zinc-300 dark:hover:bg-white/10">
                <span x-show="! shown">{{ __('app.member_ui.auth.show_password') }}</span>
                <span x-show="shown">{{ __('app.member_ui.auth.hide_password') }}</span>
            </button>
        </div>
    @else
        <input type="{{ $type }}" value="{{ $value }}" {{ $control }}>
    @endif

    @if ($hint)
        <p id="{{ $id }}-hint" class="mt-1.5 text-xs text-zinc-600 dark:text-zinc-400">{{ $hint }}</p>
    @endif
    @if ($error)
        <p id="{{ $id }}-error" class="mt-1.5 text-sm font-medium text-red-700 dark:text-red-300">{{ $error }}</p>
    @endif
</div>
