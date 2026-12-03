@props([
    'name',
    'label',
    'type' => 'text',
    'value' => null,
    'hint' => null,
])

@php
    $error = $errors->first($name);
    $isPassword = $type === 'password';
    $describedBy = trim(($hint ? "{$name}-hint " : '').($error ? "{$name}-error" : ''));
@endphp

<div @if ($isPassword) x-data="{ show: false }" @endif>
    <label for="{{ $name }}" class="mb-1.5 block text-sm font-medium text-zinc-800 dark:text-zinc-200">{{ $label }}</label>

    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}"
        @if ($isPassword) :type="show ? 'text' : 'password'" @else value="{{ $value }}" @endif
        @if ($error) aria-invalid="true" @endif
        @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
        {{ $attributes->merge(['class' => 'jf-input min-h-11 text-base '.($error ? 'border-red-500!' : '')]) }}>

    @if ($isPassword)
        <label x-cloak class="mt-1 inline-flex min-h-9 cursor-pointer items-center gap-2 text-sm text-zinc-600 dark:text-zinc-400">
            <input type="checkbox" x-model="show" class="h-4 w-4 accent-brand-600">
            {{ __('app.auth_pages.show_password') }}
        </label>
    @endif

    @if ($hint)
        <p id="{{ $name }}-hint" class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">{{ $hint }}</p>
    @endif

    @if ($error)
        <p id="{{ $name }}-error" role="alert" class="mt-1 text-sm font-medium text-red-700 dark:text-red-400">{{ $error }}</p>
    @endif
</div>
