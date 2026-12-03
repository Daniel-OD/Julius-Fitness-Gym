<x-guest-layout :heading="__('app.auth_pages.verify_title')" :intro="__('app.auth_pages.verify_intro')">
    @if (session('status') == 'verification-link-sent')
        <p role="status" class="mb-4 rounded-xl border border-emerald-500/30 bg-emerald-500/10 p-3 text-sm font-medium text-emerald-800 dark:text-emerald-300">
            {{ __('app.auth_pages.verify_sent') }}
        </p>
    @endif

    <form method="POST" action="{{ route('verification.send') }}" data-jf-form>
        @csrf
        <x-ui.button type="submit" size="lg" class="w-full">{{ __('app.auth_pages.verify_submit') }}</x-ui.button>
    </form>

    <form method="POST" action="{{ route('logout') }}" class="mt-3">
        @csrf
        <x-ui.button type="submit" variant="ghost" size="lg" class="w-full">{{ __('app.auth_pages.logout') }}</x-ui.button>
    </form>
</x-guest-layout>
