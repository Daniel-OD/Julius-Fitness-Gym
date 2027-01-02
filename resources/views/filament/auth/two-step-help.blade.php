<div class="flex flex-col gap-2 text-sm">
    @foreach (['iphone', 'android'] as $phone)
        <details name="two-step-help" class="rounded-xl border border-gray-200 px-4 py-3 dark:border-white/10" wire:ignore.self>
            <summary class="cursor-pointer font-medium text-gray-950 dark:text-white">{{ __("app.two_step.help.$phone.title") }}</summary>

            <ol class="mt-3 flex list-decimal flex-col gap-2 ps-5 text-gray-600 dark:text-gray-300">
                @foreach (__("app.two_step.help.$phone.steps") as $step)
                    <li>{{ $step }}</li>
                @endforeach
            </ol>

            <p class="mt-3 text-gray-500 dark:text-gray-400">{{ __("app.two_step.help.$phone.same_phone") }}</p>

            @if ($phone === 'android')
                <p class="mt-3">
                    <x-filament::link href="https://play.google.com/store/apps/details?id=com.google.android.apps.authenticator2" target="_blank">{{ __('app.two_step.help.android.download') }}</x-filament::link>
                </p>
            @endif
        </details>
    @endforeach
</div>
