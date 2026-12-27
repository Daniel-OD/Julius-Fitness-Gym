{{-- "Add to home screen" button. Hidden until app.js sees a phone that is not already running the installed app. --}}
@props([
    'buttonClass' => 'inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl border border-zinc-200 px-4 py-3 text-sm font-semibold text-zinc-900 transition hover:bg-zinc-50 dark:border-white/15 dark:text-white dark:hover:bg-white/5',
])

@php
    // Safari's own icons, in step order, so members can match them on screen.
    $iosIcons = [
        'M5 12h.01M12 12h.01M19 12h.01',
        'M12 15V3m0 0L8 7m4-4 4 4M8 10H6a1 1 0 0 0-1 1v9a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-9a1 1 0 0 0-1-1h-2',
        'M7 3h10a4 4 0 0 1 4 4v10a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4V7a4 4 0 0 1 4-4Zm5 5v8m-4-4h8',
    ];
@endphp

<div {{ $attributes }} data-install-app hidden>
    <button type="button" class="{{ $buttonClass }}" data-install-app-button>
        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
            stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M12 4v11" /><path d="m7 10 5 5 5-5" /><path d="M5 20h14" />
        </svg>
        {{ __('public.install.button') }}
    </button>

    <dialog data-install-app-dialog
        class="m-auto w-[min(22rem,calc(100vw-2rem))] overflow-visible rounded-2xl border border-zinc-200 bg-white p-0 text-left text-zinc-900 shadow-2xl backdrop:bg-black/70 dark:border-white/10 dark:bg-zinc-950 dark:text-white">
        <div class="max-h-[calc(100dvh-7rem)] overflow-y-auto p-5">
            <h2 class="text-base font-semibold">{{ __('public.install.title') }}</h2>

            @foreach (['ios', 'android'] as $platform)
                <ol class="mt-4 list-decimal space-y-2 pl-5 text-sm leading-relaxed text-zinc-700 dark:text-zinc-300"
                    data-install-app-steps="{{ $platform }}" hidden>
                    @foreach (trans('public.install.'.$platform) as $step)
                        <li>
                            {{ $step }}
                            @if ($platform === 'ios' && isset($iosIcons[$loop->index]))
                                <svg class="ml-1 inline-block h-6 w-6 rounded-md bg-zinc-100 p-1 align-middle text-zinc-900 dark:bg-white/10 dark:text-white"
                                    viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"
                                    stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="{{ $iosIcons[$loop->index] }}" />
                                </svg>
                            @endif
                        </li>
                    @endforeach
                </ol>
            @endforeach

            <p class="mt-4 text-xs leading-relaxed text-zinc-500 dark:text-zinc-400">{{ __('public.install.in_app_hint') }}</p>

            <form method="dialog" class="mt-5">
                <button type="submit"
                    class="min-h-11 w-full rounded-xl bg-zinc-900 px-4 py-3 text-sm font-semibold text-white dark:bg-white dark:text-black">
                    {{ __('public.install.close') }}
                </button>
            </form>
        </div>

        {{-- Points at Safari's ··· button, bottom right of an iPhone screen. --}}
        <svg class="absolute -bottom-12 right-2 h-10 w-10 text-white motion-safe:animate-bounce"
            data-install-app-arrow hidden viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"
            stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M12 4v16m0 0-6-6m6 6 6-6" />
        </svg>
    </dialog>
</div>
