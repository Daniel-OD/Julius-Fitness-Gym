<x-guest-layout :heading="__('app.auth_pages.confirm_title')" :intro="__('app.auth_pages.confirm_intro')">
    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-4" data-jf-form>
        @csrf

        <x-public.field name="password" type="password" :label="__('app.auth_pages.password')"
            required autofocus autocomplete="current-password" />

        <x-ui.button type="submit" size="lg" class="w-full">{{ __('app.auth_pages.confirm_submit') }}</x-ui.button>
    </form>
</x-guest-layout>
