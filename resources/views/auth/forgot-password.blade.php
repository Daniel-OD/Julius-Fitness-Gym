<x-guest-layout :heading="__('app.auth_pages.forgot_title')" :intro="__('app.auth_pages.forgot_intro')">
    @if (session('status'))
        <p role="status" class="mb-4 rounded-xl border border-emerald-500/30 bg-emerald-500/10 p-3 text-sm font-medium text-emerald-800 dark:text-emerald-300">
            {{ session('status') }}
        </p>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="space-y-4" data-jf-form>
        @csrf

        <x-public.field name="email" type="email" :label="__('app.auth_pages.email')" :value="old('email')"
            required autofocus autocomplete="username" inputmode="email" />

        <x-ui.button type="submit" size="lg" class="w-full">{{ __('app.auth_pages.forgot_submit') }}</x-ui.button>
    </form>

    <p class="mt-4 text-center">
        <a href="{{ route('filament.admin.auth.login') }}" class="inline-flex min-h-11 items-center text-sm font-semibold text-brand-700 underline underline-offset-4 dark:text-brand-400">
            {{ __('app.auth_pages.back_to_staff_login') }}
        </a>
    </p>
</x-guest-layout>
