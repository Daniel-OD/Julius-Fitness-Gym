@php
    $initialMode = $mode ?? 'login';

    if ($errors->has('name') || $errors->has('contact') || filled(old('name'))) {
        $initialMode = 'register';
    }

    $isLogin = $initialMode === 'login';
@endphp

<x-member.auth-shell :title="__($isLogin ? 'app.member.auth.login' : 'app.member.auth.register')" x-data="{ mode: '{{ $initialMode }}' }">
    <x-slot:heading>
        <span x-show="mode === 'login'" @unless ($isLogin) x-cloak @endunless>{{ __('app.member.auth.login') }}</span>
        <span x-show="mode === 'register'" @if ($isLogin) x-cloak @endif>{{ __('app.member.auth.register') }}</span>
    </x-slot:heading>

    <div class="flex gap-1 rounded-2xl bg-zinc-200/80 p-1 dark:bg-white/5">
        @foreach (['login' => __('app.member.auth.login'), 'register' => __('app.member.auth.register')] as $key => $label)
            <button type="button" @click="mode = '{{ $key }}'" :aria-pressed="(mode === '{{ $key }}').toString()"
                aria-pressed="{{ $initialMode === $key ? 'true' : 'false' }}"
                class="min-h-11 flex-1 rounded-xl px-3 text-sm font-semibold text-zinc-700 focus-visible:outline-2 focus-visible:outline-brand-600 aria-pressed:bg-white aria-pressed:text-zinc-950 aria-pressed:shadow-sm dark:text-zinc-400 dark:aria-pressed:bg-zinc-700 dark:aria-pressed:text-white">
                {{ $label }}
            </button>
        @endforeach
    </div>

    @if (session('status'))
        <x-member.alert type="success">{{ session('status') }}</x-member.alert>
    @endif

    @if (! empty($intendedPlan))
        <x-member.alert type="info">{{ __('app.member.plans.intended', ['plan' => $intendedPlan->name]) }}</x-member.alert>
    @endif

    <div x-show="mode === 'login'" @unless ($isLogin) x-cloak @endunless>
        <p class="mb-5 text-sm text-zinc-600 dark:text-zinc-400">{{ __('app.member.auth.login_subtitle') }}</p>
        <form method="POST" action="{{ route('member.login') }}" class="space-y-5" data-jf-form>
            @csrf
            <x-member.field id="login-email" name="email" type="email" :label="__('app.fields.email')" :value="old('email')"
                :show-error="$isLogin" required autocomplete="username" inputmode="email" />
            <x-member.field id="login-password" name="password" type="password" :label="__('app.fields.password')"
                :show-error="$isLogin" required autocomplete="current-password" />

            <div class="flex flex-wrap items-center justify-between gap-x-4">
                <label class="inline-flex min-h-11 items-center gap-2 text-sm text-zinc-700 dark:text-zinc-300">
                    <input type="checkbox" name="remember" class="h-5 w-5 rounded accent-brand-600" />
                    {{ __('app.member.auth.remember_me') }}
                </label>
                <a href="{{ route('member.password.request') }}"
                    class="inline-flex min-h-11 items-center text-sm font-semibold underline underline-offset-4">
                    {{ __('app.member_portal.forgot_password_link') }}
                </a>
            </div>

            <x-member.button size="lg" class="w-full">{{ __('app.member_portal.login_button') }}</x-member.button>
        </form>
    </div>

    <div x-show="mode === 'register'" @if ($isLogin) x-cloak @endif>
        <p class="mb-3 text-sm text-zinc-600 dark:text-zinc-400">{{ __('app.member.auth.register_subtitle') }}</p>
        <x-member.alert type="info" class="mb-5">{{ __('app.member.auth.register_verify_hint') }}</x-member.alert>

        <form method="POST" action="{{ route('member.register') }}" class="space-y-5" data-jf-form>
            @csrf
            <x-member.field id="register-name" name="name" :label="__('app.fields.name')" :value="old('name')" required autocomplete="name" />
            <x-member.field id="register-email" name="email" type="email" :label="__('app.fields.email')" :value="old('email')"
                :show-error="! $isLogin" required autocomplete="username" inputmode="email" />
            <x-member.field id="register-contact" name="contact" type="tel" :label="__('app.member.auth.contact_label')"
                :value="old('contact')" required autocomplete="tel" />
            <x-member.field id="register-password" name="password" type="password" :label="__('app.fields.password')"
                :hint="__('app.member_ui.auth.password_rules')" :show-error="! $isLogin" required autocomplete="new-password" />
            <x-member.field id="register-password-confirmation" name="password_confirmation" type="password"
                :label="__('app.fields.confirm_password')" required autocomplete="new-password" />
            <x-member.button size="lg" class="w-full">{{ __('app.member.auth.create_account') }}</x-member.button>
        </form>
    </div>
</x-member.auth-shell>
