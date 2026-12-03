<x-member.auth-shell :title="__('app.member_portal.forgot_password_title')" :heading="__('app.member_portal.forgot_password_title')"
    :intro="__('app.member_portal.forgot_password_intro')">
    @if (session('status'))
        <x-member.alert type="success">{{ session('status') }}</x-member.alert>
    @endif

    <form method="POST" action="{{ route('member.password.email') }}" class="space-y-5" data-jf-form>
        @csrf
        <x-member.field name="email" type="email" :label="__('app.fields.email')" :value="old('email')" required autofocus
            autocomplete="username" inputmode="email" />
        <x-member.button size="lg" class="w-full">{{ __('app.member_portal.forgot_password_button') }}</x-member.button>
    </form>

    <x-slot:footer>
        <x-member.button :href="route('member.login')" variant="ghost">{{ __('app.member_portal.back_to_login') }}</x-member.button>
    </x-slot:footer>
</x-member.auth-shell>
