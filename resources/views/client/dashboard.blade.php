<x-app-layout>
    <x-slot name="header">
        <h2 class="font-[Archivo] text-xl font-extrabold leading-tight text-zinc-950">
            {{ __('app.client_portal.title') }}
        </h2>
    </x-slot>

    <div class="jf-safe-x jf-safe-b mx-auto max-w-2xl space-y-4 px-4 py-5 sm:py-8">
        <div>
            <h3 class="font-[Archivo] text-2xl font-extrabold tracking-tight text-zinc-950">
                {{ __('app.client_portal.welcome', ['name' => $member->name]) }}
            </h3>
            <p class="text-sm text-zinc-600">{{ __('app.client_portal.member_code', ['code' => $member->code]) }}</p>
        </div>

        <x-member.pass
            :qr-svg="$qrSvg"
            :qr-url="route('client.qr')"
            :code="$member->code"
            :plan-name="$activeSubscription?->plan?->name"
            :status="$access->label"
            :tone="$access->isActive ? ($access->daysRemaining > 7 ? 'green' : 'amber') : ($access->tone === 'expired' ? 'red' : 'neutral')"
            :days="$activeSubscription && $access->isActive ? $access->daysRemaining : null"
            :start-date="$activeSubscription?->start_date"
            :end-date="$activeSubscription?->end_date">
            <x-member.button :href="route('client.qr')" size="lg" class="flex-1">
                <x-member.icon name="qr" />
                {{ __('app.client_portal.open_qr') }}
            </x-member.button>
        </x-member.pass>

        <x-member.card :title="__('app.client_portal.visits')">
            @if ($recentCheckIns->isEmpty())
                <x-member.empty-state :title="__('app.client_portal.no_visits')" icon="calendar" />
            @else
                <ul class="divide-y divide-zinc-200">
                    @foreach ($recentCheckIns as $checkIn)
                        <li class="flex flex-wrap items-center justify-between gap-2 py-3 text-sm">
                            <p class="font-medium text-zinc-900">{{ __('app.client_portal.checked_in_at', ['time' => $checkIn->checked_in_at->format('d.m.Y H:i')]) }}</p>
                            @if ($checkIn->checked_out_at)
                                <p class="text-zinc-600">{{ __('app.client_portal.checked_out_at', ['time' => $checkIn->checked_out_at->format('d.m.Y H:i')]) }}</p>
                            @else
                                <x-member.badge tone="green">{{ __('app.client_portal.still_present') }}</x-member.badge>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-member.card>
    </div>
</x-app-layout>
