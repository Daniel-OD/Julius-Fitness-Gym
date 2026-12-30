@php
    use App\Helpers\Helpers;

    $settings = Helpers::getSettings();
    $gymName = data_get($settings, 'general.gym_name') ?: config('app.name');
@endphp

<x-layouts.minimal :title="__('app.member_portal.change_password_title', ['gym' => $gymName])">
    <div class="mx-auto w-full max-w-md">
        <div class="mb-8 text-center">
            <h1 class="text-2xl font-semibold tracking-tight">{{ __('app.member_portal.change_password_link') }}</h1>
            <p class="mt-2 text-sm text-zinc-500 dark:text-zinc-400">
                {{ __('app.member_portal.change_password_intro') }}
            </p>
        </div>

        <div class="rounded-2xl border border-zinc-200 bg-white p-6 shadow-sm dark:border-white/10 dark:bg-zinc-950">
            <form method="POST" action="{{ route('member.password.update') }}" class="space-y-5">
                @csrf
                @method('PUT')

                <div>
                    <label for="current_password"
                        class="mb-1.5 block text-sm font-medium text-zinc-700 dark:text-zinc-300">
                        {{ __('app.member_portal.current_password') }}
                    </label>
                    <x-ui.password-input id="current_password" required autofocus
                        autocomplete="current-password"
                        class="w-full rounded-xl border border-zinc-200 bg-white px-4 py-3 text-base text-zinc-900 placeholder-zinc-400 outline-none transition focus:border-zinc-400 focus:ring-2 focus:ring-zinc-200 dark:border-white/15 dark:bg-zinc-900 dark:text-white dark:focus:border-white/30 dark:focus:ring-white/10" />
                    @error('current_password')
                        <p class="mt-2 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password"
                        class="mb-1.5 block text-sm font-medium text-zinc-700 dark:text-zinc-300">
                        {{ __('app.fields.new_password') }}
                    </label>
                    <x-ui.password-input id="password" required autocomplete="new-password"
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

                <x-ui.button type="submit" variant="primary" size="md" class="w-full">
                    {{ __('app.member_portal.change_password_button') }}
                </x-ui.button>
            </form>
        </div>

        <p class="mt-6 text-center text-sm text-zinc-500 dark:text-zinc-400">
            <a href="{{ route('member.dashboard') }}"
                class="inline-flex min-h-11 items-center px-2 font-medium text-zinc-900 hover:underline dark:text-white">
                {{ __('app.member_portal.back_to_dashboard') }}
            </a>
        </p>
    </div>
</x-layouts.minimal>
