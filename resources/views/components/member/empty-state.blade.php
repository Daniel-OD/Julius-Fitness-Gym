@props([
    'title',
    'icon' => 'ticket',
])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center gap-3 rounded-2xl border border-dashed border-zinc-300 px-6 py-10 text-center dark:border-white/15']) }}>
    <x-member.icon :name="$icon" class="h-8 w-8 text-zinc-500 dark:text-zinc-400" />
    <p class="max-w-sm text-sm text-zinc-700 dark:text-zinc-300">{{ $title }}</p>
    {{ $slot }}
</div>
