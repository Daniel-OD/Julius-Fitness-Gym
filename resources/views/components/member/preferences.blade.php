{{-- Language and theme controls, shared by the account menu and the signed-out screens. --}}
<div {{ $attributes->merge(['class' => 'flex items-center gap-2']) }}>
    <div class="flex rounded-xl border border-zinc-300 p-0.5 dark:border-white/15" role="group"
        aria-label="{{ __('app.member_ui.nav.language') }}">
        @foreach (config('app.supported_locales') as $code)
            <a href="{{ route('public.locale', $code) }}" hreflang="{{ $code }}" lang="{{ $code }}"
                @if (app()->getLocale() === $code) aria-current="true" @endif
                @class([
                    'flex min-h-11 min-w-11 items-center justify-center rounded-lg text-xs font-bold focus-visible:outline-2 focus-visible:outline-brand-600',
                    'bg-zinc-900 text-white dark:bg-white dark:text-zinc-950' => app()->getLocale() === $code,
                    'text-zinc-700 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-white/10' => app()->getLocale() !== $code,
                ])>{{ strtoupper($code) }}</a>
        @endforeach
    </div>
    <x-member.button type="button" variant="secondary" data-theme-toggle aria-label="{{ __('app.ui.toggle_theme') }}">
        <x-member.icon name="theme" />
        <span class="hidden dark:inline">{{ __('app.ui.light_mode') }}</span>
        <span class="dark:hidden">{{ __('app.ui.dark_mode') }}</span>
    </x-member.button>
</div>
