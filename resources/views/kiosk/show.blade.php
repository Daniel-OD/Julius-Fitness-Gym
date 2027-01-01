<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex">
    <title>{{ __('app.kiosk.title') }} · {{ config('app.name') }}</title>
    @vite($isActivated ? ['resources/css/app.css', 'resources/js/kiosk-scan.js'] : ['resources/css/app.css'])
</head>

<body class="h-full overflow-hidden bg-zinc-950 font-sans text-white antialiased">
    @if ($isActivated)
        <main id="kiosk" class="flex h-full flex-col items-center justify-center gap-6 px-6 text-center"
            data-scan-url="{{ route('kiosk.scan') }}" data-offline="{{ __('app.kiosk.offline') }}">
            <h1 class="text-4xl font-bold tracking-tight sm:text-6xl">{{ __('app.kiosk.title') }}</h1>
            <p class="max-w-xl text-lg text-zinc-300 sm:text-2xl">{{ __('app.kiosk.subtitle') }}</p>

            <video id="kiosk-video" class="hidden aspect-square w-full max-w-[min(20rem,45vh)] -scale-x-100 rounded-3xl border-4 border-white/30 object-cover"
                muted playsinline></video>
            <canvas id="kiosk-canvas" class="hidden"></canvas>

            <p class="text-sm font-medium text-zinc-400">{{ __('app.kiosk.waiting') }}</p>
        </main>

        <div id="kiosk-result" role="status"
            class="fixed inset-0 z-10 hidden flex-col items-center justify-center gap-6 px-6 text-center">
            <img id="kiosk-photo" alt="" class="hidden h-40 w-40 rounded-full border-4 border-white object-cover">
            <p id="kiosk-icon" class="text-8xl"></p>
            <p id="kiosk-message" class="max-w-3xl text-3xl font-bold tracking-tight sm:text-5xl"></p>
        </div>
    @else
        <main class="flex h-full flex-col items-center justify-center gap-6 px-6 text-center">
            <p class="max-w-md text-xl font-semibold">{{ __('app.kiosk.inactive') }}</p>
            <a href="{{ route('reception.kiosk') }}"
                class="rounded-full bg-white px-6 py-3 text-sm font-semibold text-black">
                {{ __('app.kiosk.signin') }}
            </a>
        </main>
    @endif
</body>

</html>
