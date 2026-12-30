{{-- "Add to home screen" button. Hidden until app.js sees a phone that is not already running the installed app. --}}
@props([
    'buttonClass' => 'inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl border border-zinc-200 px-4 py-3 text-sm font-semibold text-zinc-900 transition hover:bg-zinc-50 dark:border-white/15 dark:text-white dark:hover:bg-white/5',
])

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

            <x-ui.install-steps />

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
