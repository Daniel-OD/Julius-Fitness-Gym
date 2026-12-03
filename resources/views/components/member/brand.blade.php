@props(['href'])

@php
    use App\Helpers\Helpers;
    use Illuminate\Support\Facades\Storage;

    $settings = Helpers::getSettings();
    $gymName = data_get($settings, 'general.gym_name') ?: config('app.name');
    $logoPath = data_get($settings, 'general.gym_logo');
    $logoPath = is_array($logoPath) ? ($logoPath[0] ?? null) : $logoPath;
    $logoUrl = is_string($logoPath) && filled($logoPath) ? Storage::disk('public')->url($logoPath) : null;
@endphp

<a href="{{ $href }}"
    {{ $attributes->merge(['class' => 'flex min-h-11 min-w-0 items-center gap-2.5 rounded-lg focus-visible:outline-2 focus-visible:outline-brand-600']) }}>
    @if ($logoUrl)
        <img src="{{ $logoUrl }}" alt="" class="h-9 w-9 shrink-0 rounded-lg object-cover" />
    @else
        <span aria-hidden="true" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-brand-500 text-zinc-950">
            <x-member.icon name="dumbbell" />
        </span>
    @endif
    <span class="truncate font-[Archivo] text-sm font-extrabold tracking-tight text-zinc-950 dark:text-white">{{ $gymName }}</span>
</a>
