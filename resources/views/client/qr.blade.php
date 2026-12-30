<x-layouts.minimal :title="$member->name . ' · QR'">
    <div class="flex flex-1 flex-col items-center text-center">
        <h1 class="text-2xl font-semibold tracking-tight">{{ $member->name }}</h1>
        <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">{{ $member->code }}</p>

        <div class="mt-10 w-full max-w-xs rounded-3xl border border-zinc-200 bg-white p-6 shadow-sm">
            <x-live-qr :svg="$qrSvg" :url="route('client.qr.live')"
                class="mx-auto aspect-square w-full max-w-[260px] [&_svg]:h-full [&_svg]:w-full" />
        </div>

        <div class="mt-8">
            @include('client.partials.subscription-badge', ['access' => $access])
        </div>

        <p class="mt-6 text-sm text-zinc-600 dark:text-zinc-400">{{ __('app.client_portal.qr_hint') }}</p>

        <a href="{{ route('client.dashboard') }}"
            class="mt-8 inline-flex min-h-11 items-center px-3 text-sm font-medium text-zinc-600 transition-colors hover:text-zinc-900 dark:text-zinc-300 dark:hover:text-white">
            ← {{ __('app.client_portal.title') }}
        </a>
    </div>
</x-layouts.minimal>
