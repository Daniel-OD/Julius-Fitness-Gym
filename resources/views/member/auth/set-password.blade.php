@php
    use App\Helpers\Helpers;

    $settings = Helpers::getSettings();
    $gymName = data_get($settings, 'general.gym_name') ?: config('app.name');
@endphp

<x-layouts.minimal :title="__('app.member_portal.set_password_title', ['gym' => $gymName])">
    <div class="mx-auto w-full max-w-md">
        <div class="mb-8 text-center">
            <h1 class="text-2xl font-semibold tracking-tight">{{ $gymName }}</h1>
            <p class="mt-2 text-sm text-zinc-500 dark:text-zinc-400">
                {{ $formAction ? __('app.member_portal.set_password_intro') : __('app.member_portal.set_password_request_intro') }}
            </p>
        </div>

        @if (session('status'))
            <div
                class="mb-6 rounded-xl border border-emerald-500/25 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-700 dark:text-emerald-300">
                {{ session('status') }}
            </div>
        @endif

        <div class="rounded-2xl border border-zinc-200 bg-white p-6 shadow-sm dark:border-white/10 dark:bg-zinc-950">
            <form method="POST" action="{{ $formAction ?? route('member.set-password.send') }}" class="space-y-5">
                @csrf

                <div>
                    <label for="email" class="mb-1.5 block text-sm font-medium text-zinc-700 dark:text-zinc-300">
                        {{ __('app.fields.email') }}
                    </label>
                    <input type="email" id="email" name="email" value="{{ old('email', $email) }}" required @readonly($formAction)
                        class="w-full rounded-xl border border-zinc-200 bg-zinc-50 px-4 py-3 text-base text-zinc-600 dark:border-white/15 dark:bg-zinc-900/50 dark:text-zinc-300" />
                    @error('email')
                        <p class="mt-2 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                @if ($formAction)
                <div>
                    <label for="password" class="mb-1.5 block text-sm font-medium text-zinc-700 dark:text-zinc-300">
                        {{ __('app.fields.password') }}
                    </label>
                    <x-ui.password-input id="password" required autofocus autocomplete="new-password"
                        class="w-full rounded-xl border border-zinc-200 bg-white px-4 py-3 text-base text-zinc-900 placeholder-zinc-400 outline-none transition focus:border-zinc-400 focus:ring-2 focus:ring-zinc-200 dark:border-white/15 dark:bg-zinc-900 dark:text-white dark:focus:border-white/30 dark:focus:ring-white/10" />
                    @error('password')
                        <p class="mt-2 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password_confirmation"
                        class="mb-1.5 block text-sm font-medium text-zinc-700 dark:text-zinc-300">
                        {{ __('app.member_portal.password_confirmation') }}
                    </label>
                    <x-ui.password-input id="password_confirmation" required
                        autocomplete="new-password"
                        class="w-full rounded-xl border border-zinc-200 bg-white px-4 py-3 text-base text-zinc-900 placeholder-zinc-400 outline-none transition focus:border-zinc-400 focus:ring-2 focus:ring-zinc-200 dark:border-white/15 dark:bg-zinc-900 dark:text-white dark:focus:border-white/30 dark:focus:ring-white/10" />
                </div>

                @endif

                <x-ui.button type="submit" variant="primary" size="md" class="w-full">
                    {{ $formAction ? __('app.member_portal.set_password_button') : __('app.member_portal.set_password_request_button') }}
                </x-ui.button>
            </form>
        </div>

        <p class="mt-6 text-center text-sm text-zinc-500 dark:text-zinc-400">
            <a href="{{ route('member.login') }}" class="inline-flex min-h-11 items-center px-2 font-medium text-zinc-900 hover:underline dark:text-white">
                {{ __('app.member_portal.back_to_login') }}
            </a>
        </p>
    </div>
</x-layouts.minimal>
