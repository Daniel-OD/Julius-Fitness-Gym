@props([
    'qrSvg',
    'qrUrl',
    'code',
    'planName' => null,
    'status' => null,
    'tone' => 'neutral',
    'days' => null,
    'startDate' => null,
    'endDate' => null,
    'emptyText' => null,
])

@php
    $progress = null;

    if ($days !== null && $startDate && $endDate) {
        $total = max(1, (int) $startDate->diffInDays($endDate));
        $progress = (int) round(min(1, max(0, $days / $total)) * 100);
    }

    $barColor = match ($tone) {
        'green' => 'bg-emerald-400',
        'amber' => 'bg-amber-400',
        'red' => 'bg-red-400',
        default => 'bg-brand-500',
    };
@endphp

{{-- The membership pass: always dark so it reads as a physical card in both themes. --}}
<section {{ $attributes->merge(['class' => 'dark overflow-hidden rounded-3xl bg-zinc-950 text-white ring-1 ring-white/10']) }}>
    <div class="h-1.5 bg-brand-500" aria-hidden="true"></div>
    <div class="p-5 sm:p-6">
        <div class="flex items-start justify-between gap-4">
            <div class="min-w-0">
                @if ($status)
                    <x-member.badge :tone="$tone">{{ $status }}</x-member.badge>
                @endif
                @if ($planName)
                    <h2 class="mt-2 break-words font-[Archivo] text-xl font-extrabold leading-tight">{{ $planName }}</h2>
                @endif

                @if ($days !== null && $days > 0)
                    <p class="mt-3 flex flex-wrap items-baseline gap-x-2">
                        <span class="font-[Archivo] text-5xl font-black leading-none tabular-nums">{{ $days }}</span>
                        <span class="text-sm text-zinc-300">{{ trans_choice('app.member_ui.pass.days_left', $days) }}</span>
                    </p>
                @elseif ($days === 0)
                    <p class="mt-3 text-lg font-bold text-amber-300">{{ __('app.member_ui.pass.expires_today') }}</p>
                @endif

                @if ($emptyText)
                    <p class="mt-3 text-sm text-zinc-300">{{ $emptyText }}</p>
                @endif
            </div>

            <a href="{{ $qrUrl }}" aria-label="{{ __('app.member_ui.pass.enlarge_qr') }}"
                class="shrink-0 rounded-2xl text-center focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-300">
                <span class="block h-28 w-28 rounded-2xl bg-white p-2 sm:h-36 sm:w-36 [&_svg]:h-full [&_svg]:w-full">{!! $qrSvg !!}</span>
                <span class="mt-1.5 block text-xs font-semibold tracking-widest text-zinc-300">{{ $code }}</span>
            </a>
        </div>

        @if ($progress !== null)
            <div class="mt-4">
                <div class="h-2 overflow-hidden rounded-full bg-white/10" role="progressbar" aria-valuemin="0" aria-valuemax="100"
                    aria-valuenow="{{ $progress }}" aria-label="{{ __('app.member_ui.pass.time_left') }}">
                    <div class="h-full rounded-full {{ $barColor }}" style="width: {{ $progress }}%"></div>
                </div>
                <div class="mt-1.5 flex justify-between gap-4 text-xs text-zinc-400">
                    <span>{{ $startDate->translatedFormat('d M Y') }}</span>
                    <span>{{ __('app.member_ui.pass.until', ['date' => $endDate->translatedFormat('d M Y')]) }}</span>
                </div>
            </div>
        @endif

        <div class="mt-5 flex flex-col gap-2 sm:flex-row">
            {{ $slot }}
        </div>
    </div>
</section>
