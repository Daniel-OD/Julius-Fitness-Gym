<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex">
    <title>{{ __('app.reception.title') }} · {{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/reception-scan.js'])
</head>

<body class="h-full overflow-hidden bg-zinc-950 font-sans text-white antialiased">
    <div id="scanner-root" class="relative flex h-dvh flex-col" data-scan-url="{{ route('reception.scan.store') }}"
        data-scanning="{{ __('app.reception.scanning') }}"
        data-camera-error="{{ __('app.reception.camera_error') }}"
        data-session-expired="{{ __('app.scan_screens.session_expired') }}"
        data-throttled="{{ __('app.scan_screens.throttled') }}"
        data-request-failed="{{ __('app.scan_screens.request_failed') }}">

        {{-- Camera feed --}}
        <video id="scanner-video" class="absolute inset-0 h-full w-full object-cover opacity-60" muted playsinline aria-hidden="true"></video>
        <canvas id="scanner-canvas" class="hidden"></canvas>

        {{-- Full-screen result; tap to dismiss early --}}
        <button type="button" id="result-overlay"
            class="absolute inset-0 z-20 hidden w-full cursor-pointer items-center justify-center overflow-y-auto">
            <span class="flex flex-col items-center gap-4 px-6 py-8 text-center">
                <span class="flex h-28 w-28 items-center justify-center rounded-full bg-white/20" aria-hidden="true">
                    <svg class="h-16 w-16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                        <path data-result-icon="green" d="M20 6 9 17l-5-5" />
                        <path data-result-icon="yellow" d="M12 6v8m0 4h.01" />
                        <path data-result-icon="red" d="M18 6 6 18M6 6l12 12" />
                    </svg>
                </span>
                <span id="result-member" class="text-4xl font-bold tracking-tight sm:text-5xl"></span>
                <span id="result-message" class="max-w-xl text-xl font-medium sm:text-2xl"></span>
                <span id="result-plan" class="text-lg text-white/90"></span>
                <span class="mt-4 text-sm text-white/80">{{ __('app.scan_screens.dismiss') }}</span>
            </span>
        </button>

        {{-- Screen reader announcement of each result --}}
        <p id="result-announcer" class="sr-only" role="status" aria-live="assertive"></p>

        <header class="jf-safe-x relative z-10 flex items-center justify-between gap-3 bg-zinc-950/70 py-3">
            <div class="min-w-0">
                <h1 class="text-lg font-semibold tracking-tight">{{ __('app.reception.title') }}</h1>
                <p class="text-sm text-zinc-300">{{ __('app.reception.subtitle') }}</p>
            </div>
            <a href="{{ url('/office') }}"
                class="inline-flex min-h-11 shrink-0 items-center rounded-full border border-white/25 px-4 text-center text-sm font-medium text-white hover:bg-white/10">
                {{ __('app.reception.back') }}
            </a>
        </header>

        <main class="relative z-10 flex min-h-0 flex-1 flex-col items-center justify-center gap-4 px-4">
            <div class="aspect-square w-[min(70vw,40dvh,20rem)] shrink rounded-3xl border-4 border-brand-500/80" aria-hidden="true"></div>
            <p id="scanner-status" role="status" class="max-w-md rounded-2xl bg-zinc-950/80 px-4 py-2 text-center text-sm font-medium">{{ __('app.scan_screens.starting_camera') }}</p>
            <button type="button" id="camera-retry" class="hidden min-h-11 rounded-full bg-brand-700 px-5 text-sm font-semibold text-white hover:bg-brand-800">
                {{ __('app.scan_screens.retry_camera') }}
            </button>
        </main>

        <footer class="jf-safe-x jf-safe-b relative z-10 bg-zinc-950/80 pt-3">
            <div id="recent-scans" class="mx-auto mb-3 hidden w-full max-w-md">
                <h2 class="text-sm font-semibold text-zinc-300">{{ __('app.scan_screens.recent') }}</h2>
                <ul id="recent-scans-list" class="mt-1 max-h-[14dvh] space-y-1 overflow-y-auto text-sm"></ul>
            </div>
            <form id="manual-form" class="mx-auto w-full max-w-md">
                <label for="manual-code" class="mb-1.5 block text-sm text-zinc-300">{{ __('app.reception.manual_label') }}</label>
                <div class="flex items-center gap-2">
                    <input id="manual-code" type="text" autocomplete="off" autocapitalize="off" spellcheck="false" enterkeyhint="go"
                        aria-describedby="manual-hint"
                        placeholder="{{ __('app.reception.manual_placeholder') }}"
                        class="min-h-12 w-full min-w-0 rounded-full border border-white/25 bg-white/10 px-4 text-base text-white placeholder-zinc-400 focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-500/50">
                    <button type="submit"
                        class="min-h-12 shrink-0 rounded-full bg-white px-5 text-sm font-semibold text-black hover:bg-zinc-200">
                        {{ __('app.reception.submit') }}
                    </button>
                </div>
                <p id="manual-hint" class="mt-1.5 text-xs text-zinc-400">{{ __('app.scan_screens.manual_hint') }}</p>
            </form>
        </footer>
    </div>
</body>

</html>
