<x-layouts.minimal :title="$member->name . ' · QR'">
    <div class="flex flex-1 flex-col items-center text-center">
        <h1 class="font-[Archivo] text-2xl font-extrabold tracking-tight">{{ $member->name }}</h1>

        <div class="mt-5 aspect-square w-full max-w-sm rounded-3xl border border-zinc-200 bg-white p-4 [&_svg]:h-full [&_svg]:w-full"
            role="img" aria-label="{{ __('app.members.qr.title') }}">
            {!! $qrSvg !!}
        </div>

        <p class="mt-4 text-xl font-bold tracking-[0.2em]">{{ $member->code }}</p>

        <div class="mt-4">
            <x-member.badge :tone="$access->isActive ? 'green' : ($access->tone === 'expired' ? 'red' : 'neutral')" class="text-sm">{{ $access->label }}</x-member.badge>
        </div>

        <p class="mt-4 text-sm text-zinc-600 dark:text-zinc-400">{{ __('app.client_portal.qr_hint') }}</p>

        <x-member.button :href="route('client.dashboard')" variant="secondary" size="lg" class="mt-6 w-full max-w-sm">
            <x-member.icon name="chevron-left" />
            {{ __('app.client_portal.title') }}
        </x-member.button>
    </div>
</x-layouts.minimal>
