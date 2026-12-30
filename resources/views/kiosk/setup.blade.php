<x-layouts.minimal :title="__('app.kiosk.setup_title') . ' · ' . config('app.name')">
    <div class="flex flex-1 flex-col items-center justify-center gap-6 py-10 text-center">
        <h1 class="text-2xl font-semibold tracking-tight">{{ __('app.kiosk.setup_title') }}</h1>

        @if (session('status'))
            <p class="text-sm font-medium text-emerald-700 dark:text-emerald-400">{{ session('status') }}</p>
        @endif

        <p class="max-w-md text-sm text-zinc-600 dark:text-zinc-400">{{ __('app.kiosk.setup_help') }}</p>

        @if ($isActivated)
            <p class="max-w-md text-sm font-medium text-orange-700 dark:text-orange-400">{{ __('app.kiosk.replace') }}</p>
        @endif

        <form method="POST" action="{{ route('reception.kiosk.activate') }}" class="w-full max-w-xs">
            @csrf
            <button type="submit"
                class="min-h-11 w-full rounded-full bg-zinc-900 px-5 py-3 text-sm font-semibold text-white dark:bg-white dark:text-black">
                {{ __('app.kiosk.activate') }}
            </button>
        </form>

        @if ($isActivated)
            <form method="POST" action="{{ route('reception.kiosk.deactivate') }}">
                @csrf
                @method('DELETE')
                <button type="submit" class="min-h-11 px-3 text-sm font-medium text-red-700 dark:text-red-400">
                    {{ __('app.kiosk.deactivate') }}
                </button>
            </form>
        @endif

        <a href="{{ url('/office') }}" class="min-h-11 px-3 text-sm text-zinc-600 dark:text-zinc-400">
            ← {{ __('app.reception.back') }}
        </a>
    </div>
</x-layouts.minimal>
