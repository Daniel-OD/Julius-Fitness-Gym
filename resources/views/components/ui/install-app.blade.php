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
        class="m-auto w-[min(22rem,calc(100vw-2rem))] rounded-2xl border border-zinc-200 bg-white p-5 text-left text-zinc-900 shadow-2xl backdrop:bg-black/70 dark:border-white/10 dark:bg-zinc-950 dark:text-white">
        <h2 class="text-base font-semibold">{{ __('public.install.title') }}</h2>

        @foreach (['ios', 'android'] as $platform)
            <ol class="mt-4 list-decimal space-y-2 pl-5 text-sm leading-relaxed text-zinc-700 dark:text-zinc-300"
                data-install-app-steps="{{ $platform }}" hidden>
                @foreach (trans('public.install.'.$platform) as $step)
                    <li>{{ $step }}</li>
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
    </dialog>
</div>
