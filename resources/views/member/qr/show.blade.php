@php
    use App\Helpers\Helpers;

    $gymName = data_get(Helpers::getSettings(), 'general.gym_name') ?: config('app.name');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover" />
    <meta name="apple-mobile-web-app-capable" content="yes" />
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent" />
    <meta name="theme-color" content="#000000" />
    <title>{{ __('app.members.qr.title') }} · {{ $gymName }}</title>
    @vite(['resources/css/app.css'])
</head>

<body class="min-h-dvh bg-black text-white print:bg-white print:text-black" id="qr-body">
    <div class="jf-safe-x mx-auto flex min-h-dvh w-full max-w-md flex-col gap-4 px-4 pb-[max(1rem,env(safe-area-inset-bottom))] pt-[max(1rem,env(safe-area-inset-top))]">
        <div class="flex items-center justify-between gap-3 print:hidden">
            <x-member.button :href="route('member.dashboard')" variant="secondary">
                <x-member.icon name="chevron-left" />
                {{ __('app.member_portal.back_to_dashboard') }}
            </x-member.button>
            <p class="truncate text-sm text-zinc-400">{{ $gymName }}</p>
        </div>

        <main class="flex flex-1 flex-col items-center justify-center text-center">
            <h1 class="font-[Archivo] text-2xl font-extrabold">{{ $member->name }}</h1>

            {{-- Sized to the shorter viewport side so the whole code stays on screen in landscape. --}}
            <div class="mt-4 aspect-square w-[min(100%,60dvh)] rounded-3xl bg-white p-4 [&_svg]:h-full [&_svg]:w-full"
                role="img" aria-label="{{ __('app.members.qr.title') }}">
                {!! $qrSvg !!}
            </div>

            <p class="mt-4 text-xl font-bold tracking-[0.2em]">{{ $member->code }}</p>
            <p class="mt-2 max-w-xs text-sm text-zinc-300 print:hidden">{{ __('app.member_portal.qr_scan_hint') }}</p>
            <p class="mt-1 max-w-xs text-xs text-zinc-400 print:hidden">{{ __('app.member_ui.qr.brightness_hint') }}</p>
        </main>

        <div class="grid grid-cols-2 gap-3 print:hidden">
            <x-member.button :href="route('member.qr.download')" variant="secondary">
                <x-member.icon name="download" />
                {{ __('app.members.qr.download') }}
            </x-member.button>
            <x-member.button type="button" variant="secondary" onclick="window.print()">
                <x-member.icon name="print" />
                {{ __('app.members.qr.print') }}
            </x-member.button>
        </div>
    </div>

    <script>
        // Keep screen awake while on this page (Wake Lock API)
        if ('wakeLock' in navigator) {
            navigator.wakeLock.request('screen').catch(() => {});
            document.addEventListener('visibilitychange', () => {
                if (document.visibilityState === 'visible') {
                    navigator.wakeLock.request('screen').catch(() => {});
                }
            });
        }
    </script>
</body>

</html>
