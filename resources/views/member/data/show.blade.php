@extends('member.layouts.app')

@section('content')
    <div class="mx-auto max-w-2xl space-y-6">
        @if (session('success'))
            <div class="rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700 dark:border-green-800/40 dark:bg-green-900/20 dark:text-green-400">
                {{ session('success') }}
            </div>
        @endif

        <div>
            <h1 class="text-2xl font-semibold tracking-tight">{{ __('app.member_data.title') }}</h1>
            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">
                {{ __('app.member_data.intro') }}
                @if (\App\Support\PublicSignup::open())
                    <a href="{{ route('privacy') }}" class="underline">{{ __('app.member_data.privacy_link') }}</a>
                @endif
            </p>
        </div>

        <section class="rounded-2xl border border-zinc-200 bg-white p-5 dark:border-white/10 dark:bg-zinc-950">
            <h2 class="font-semibold">{{ __('app.member_data.copy_title') }}</h2>
            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">{{ __('app.member_data.copy_help') }}</p>
            <x-ui.button :href="route('member.data.download')" variant="primary" size="md" class="mt-4">
                {{ __('app.member_data.download') }}
            </x-ui.button>
        </section>

        <section class="rounded-2xl border border-zinc-200 bg-white p-5 dark:border-white/10 dark:bg-zinc-950">
            <h2 class="font-semibold">{{ __('app.member_data.delete_title') }}</h2>

            @if ($member->deletion_requested_at)
                <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">
                    {{ __('app.member_data.pending', ['date' => $member->deletion_requested_at->format('d.m.Y')]) }}
                </p>
                <form method="POST" action="{{ route('member.data.deletion.cancel') }}" class="mt-4">
                    @csrf
                    @method('DELETE')
                    <x-ui.button type="submit" variant="secondary" size="md">{{ __('app.member_data.cancel') }}</x-ui.button>
                </form>
            @else
                <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">{{ __('app.member_data.delete_help') }}</p>
                <form method="POST" action="{{ route('member.data.deletion') }}" class="mt-4 space-y-3">
                    @csrf
                    <label for="current-password" class="block text-sm font-medium">{{ __('app.fields.password') }}</label>
                    <x-ui.password-input id="current-password" name="current_password" required autocomplete="current-password"
                        class="block w-full rounded-2xl border border-zinc-200 bg-white px-4 py-3 text-base text-zinc-900 outline-none dark:border-white/10 dark:bg-zinc-950 dark:text-white" />
                    @error('current_password')
                        <p class="text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                    <x-ui.button type="submit" variant="secondary" size="md">{{ __('app.member_data.delete') }}</x-ui.button>
                </form>
            @endif
        </section>
    </div>
@endsection
