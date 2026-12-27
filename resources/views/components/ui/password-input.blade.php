@props([
    'id',
    'name' => null,
])

<div x-data="{ shown: false }" class="relative">
    <input id="{{ $id }}" name="{{ $name ?? $id }}" type="password" :type="shown ? 'text' : 'password'"
        {{ $attributes->class('pr-24') }} />
    <button type="button" tabindex="-1" x-on:click="shown = ! shown" :aria-pressed="shown.toString()" aria-controls="{{ $id }}"
        class="absolute inset-y-0 right-0 min-w-11 px-4 text-xs font-semibold text-zinc-600 dark:text-zinc-300">
        <span x-show="! shown">{{ __('app.member_portal.show_password') }}</span>
        <span x-show="shown" x-cloak>{{ __('app.member_portal.hide_password') }}</span>
    </button>
</div>
