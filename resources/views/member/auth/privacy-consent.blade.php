<x-layouts.minimal :title="__('app.member_data.consent_title')">
    <div class="mx-auto w-full max-w-md">
        <div class="mb-8 text-center">
            <h1 class="text-2xl font-semibold tracking-tight">{{ __('app.member_data.consent_title') }}</h1>
            <p class="mt-2 text-sm text-zinc-500 dark:text-zinc-400">{{ __('app.member_data.consent_intro') }}</p>
        </div>

        <div class="rounded-2xl border border-zinc-200 bg-white p-6 shadow-sm dark:border-white/10 dark:bg-zinc-950">
            <form method="POST" action="{{ route($portal.'.privacy-consent.store') }}" class="space-y-5">
                @csrf
                <x-member.privacy-checkbox />
                <x-ui.button type="submit" variant="primary" size="md" class="w-full">
                    {{ __('app.member_data.consent_button') }}
                </x-ui.button>
            </form>
        </div>

        <div class="mt-6 flex flex-wrap items-center justify-center gap-x-6 text-sm text-zinc-500 dark:text-zinc-400">
            @if ($portal === 'member')
                <a href="{{ route('member.data') }}" class="inline-flex min-h-11 items-center underline">{{ __('app.member_data.title') }}</a>
            @endif
            <form method="POST" action="{{ route($portal === 'member' ? 'member.logout' : 'logout') }}">
                @csrf
                <button type="submit" class="inline-flex min-h-11 items-center underline">{{ __('app.member.auth.logout') }}</button>
            </form>
        </div>
    </div>
</x-layouts.minimal>
