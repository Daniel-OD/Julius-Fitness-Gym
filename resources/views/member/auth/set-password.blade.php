@php
    use App\Helpers\Helpers;

    $gymName = data_get(Helpers::getSettings(), 'general.gym_name') ?: config('app.name');
    $title = __('app.member_portal.set_password_title', ['gym' => $gymName]);
@endphp

<x-member.auth-shell :title="$title" :heading="__('app.member_ui.auth.set_password_heading')"
    :intro="$formAction ? __('app.member_portal.set_password_intro') : __('app.member_portal.set_password_request_intro')">
    @if (session('status'))
        <x-member.alert type="success">{{ session('status') }}</x-member.alert>
    @endif

    <form method="POST" action="{{ $formAction ?? route('member.set-password.send') }}" class="space-y-5" data-jf-form>
        @csrf
        <x-member.field name="email" type="email" :label="__('app.fields.email')" :value="old('email', $email)" required
            :readonly="(bool) $formAction" autocomplete="username" inputmode="email" />

        @if ($formAction)
            <x-member.field name="password" type="password" :label="__('app.fields.password')"
                :hint="__('app.member_ui.auth.password_rules')" required autofocus autocomplete="new-password" />
            <x-member.field name="password_confirmation" type="password" :label="__('app.member_portal.password_confirmation')"
                required autocomplete="new-password" />
        @endif

        <x-member.button size="lg" class="w-full">
            {{ $formAction ? __('app.member_portal.set_password_button') : __('app.member_portal.set_password_request_button') }}
        </x-member.button>
    </form>

    <x-slot:footer>
        <x-member.button :href="route('member.login')" variant="ghost">{{ __('app.member_portal.back_to_login') }}</x-member.button>
    </x-slot:footer>
</x-member.auth-shell>
