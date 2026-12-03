<x-member.auth-shell :title="__('app.member.auth.verify_email')" :heading="__('app.member.auth.verify_email')"
    :intro="__('app.member.auth.verify_email_sent_to', ['email' => auth('member')->user()->email])">
    @if (! empty($intendedPlan))
        <x-member.alert type="info">{{ __('app.member.plans.intended_after_verify', ['plan' => $intendedPlan->name]) }}</x-member.alert>
    @endif

    @if (session('status'))
        <x-member.alert type="success">
            {{ session('status') === 'verification-link-sent' ? __('app.member.auth.verification_sent') : session('status') }}
        </x-member.alert>
    @endif

    <p class="text-sm text-zinc-700 dark:text-zinc-300">{{ __('app.member_ui.auth.verify_help') }}</p>

    <form method="POST" action="{{ route('member.verification.resend') }}" data-jf-form>
        @csrf
        <x-member.button size="lg" class="w-full">{{ __('app.member.auth.resend_verification') }}</x-member.button>
    </form>

    <x-slot:footer>
        <form method="POST" action="{{ route('member.logout') }}">
            @csrf
            <x-member.button variant="ghost">{{ __('app.member.auth.logout') }}</x-member.button>
        </form>
    </x-slot:footer>
</x-member.auth-shell>
