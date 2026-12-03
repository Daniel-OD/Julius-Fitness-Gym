<x-guest-layout :heading="__('app.auth_pages.reset_title')">
    <form method="POST" action="{{ route('password.store') }}" class="space-y-4" data-jf-form>
        @csrf

        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <x-public.field name="email" type="email" :label="__('app.auth_pages.email')" :value="old('email', $request->email)"
            required autocomplete="username" inputmode="email" />

        <x-public.field name="password" type="password" :label="__('app.auth_pages.password_new')"
            :hint="__('app.auth_pages.password_hint')" required autofocus autocomplete="new-password" minlength="8" />

        <x-public.field name="password_confirmation" type="password" :label="__('app.auth_pages.password_confirm')"
            required autocomplete="new-password" minlength="8" />

        <x-ui.button type="submit" size="lg" class="w-full">{{ __('app.auth_pages.reset_submit') }}</x-ui.button>
    </form>
</x-guest-layout>
