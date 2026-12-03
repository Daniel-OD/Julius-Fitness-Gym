@props([
    'title' => null,
    'description' => null,
    'hasClasses' => false,
])

@php
    $membershipCta = auth('member')->check()
        ? route('member.plans')
        : url('/#abonamente');

    $pageTitle = $title ?? __('public.meta.title');
    $pageDescription = $description ?? __('public.meta.description');
    $contact = \App\Support\PublicContact::current();
    $openingHours = \App\Support\OpeningHours::current();

    $navLinks = array_filter([
        '#abonamente' => __('public.nav.memberships'),
        '#clase' => $hasClasses ? __('public.site.classes') : null,
        '#program' => __('public.nav.schedule'),
        '#servicii' => __('public.nav.services'),
        '#contact' => __('public.nav.contact'),
    ]);

    $structuredData = array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'ExerciseGym',
        'name' => 'Julius Fitness Gym',
        'url' => url('/'),
        'telephone' => $contact->phone,
        'email' => $contact->email,
        'address' => $contact->address,
    ]);
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth motion-reduce:scroll-auto">

<head>
    <x-layouts.partials.head-meta :title="$pageTitle" :description="$pageDescription" />
    <link rel="canonical" href="{{ url()->current() }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Julius Fitness Gym">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ $pageDescription }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:locale" content="{{ app()->getLocale() }}">
    <script type="application/ld+json">{!! json_encode($structuredData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="jf-min-h-screen bg-zinc-50 font-sans text-zinc-900 antialiased dark:bg-black dark:text-white">
    <a href="#main"
        class="sr-only focus:not-sr-only focus:fixed focus:left-3 focus:top-3 focus:z-[60] focus:rounded-full focus:bg-white focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-zinc-900 focus:shadow-lg">
        {{ __('public.site.skip') }}
    </a>

    <header
        class="jf-safe-t fixed inset-x-0 top-0 z-50 border-b border-zinc-200/80 bg-white/90 backdrop-blur-xl dark:border-white/8 dark:bg-black/80"
        data-public-header>
        <div class="jf-safe-x mx-auto flex h-14 max-w-7xl items-center gap-2 px-4 sm:h-16 sm:gap-4 sm:px-6 lg:px-8">
            <a href="{{ url('/') }}" class="flex min-w-0 items-center gap-2.5">
                <x-application-mark class="h-9 w-9 shrink-0" />
                <span class="jf-display truncate text-sm font-extrabold tracking-tight text-zinc-900 dark:text-white">Julius Fitness</span>
            </a>

            <nav class="ml-2 hidden items-center gap-1 lg:flex" aria-label="{{ __('public.nav.menu') }}">
                @foreach ($navLinks as $href => $label)
                    <a href="{{ $href }}"
                        class="rounded-full px-3 py-2 text-sm font-medium text-zinc-600 transition-colors duration-200 hover:bg-zinc-100 hover:text-zinc-900 dark:text-white/70 dark:hover:bg-white/5 dark:hover:text-white">{{ $label }}</a>
                @endforeach
            </nav>

            <div class="ml-auto hidden items-center gap-2 lg:flex">
                <x-public.locale-switcher />
                <button type="button" data-theme-toggle
                    class="min-h-9 rounded-full border border-zinc-200 px-3 py-1.5 text-xs font-medium text-zinc-600 transition-colors hover:bg-zinc-100 dark:border-white/15 dark:text-white/70 dark:hover:bg-white/5"
                    aria-label="{{ __('public.ui.toggle_theme') }}">
                    <span class="hidden dark:inline">{{ __('public.ui.light_mode') }}</span>
                    <span class="dark:hidden">{{ __('public.ui.dark_mode') }}</span>
                </button>
                @auth('member')
                    <x-ui.button :href="route('member.dashboard')" variant="primary" size="md">
                        {{ __('public.nav.portal') }}
                    </x-ui.button>
                @else
                    <x-ui.button :href="route('member.login')" variant="ghost" size="md">
                        {{ __('public.nav.login') }}
                    </x-ui.button>
                    <x-ui.button :href="$membershipCta" variant="primary" size="md">
                        {{ __('public.nav.membership_cta') }}
                    </x-ui.button>
                @endauth
            </div>

            <a href="{{ auth('member')->check() ? route('member.dashboard') : route('member.login') }}"
                class="ml-auto inline-flex min-h-11 shrink-0 items-center rounded-full px-3 text-sm font-semibold text-zinc-900 dark:text-white lg:hidden">
                {{ auth('member')->check() ? __('public.nav.portal') : __('public.nav.login') }}
            </a>

            <button type="button" data-public-nav-toggle
                class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full border border-zinc-200 text-zinc-700 dark:border-white/15 dark:text-white lg:hidden"
                aria-expanded="false" aria-controls="public-mobile-nav" aria-label="{{ __('public.nav.menu') }}">
                <svg class="h-5 w-5" data-public-nav-icon-open viewBox="0 0 24 24" fill="none" stroke="currentColor"
                    stroke-width="2" stroke-linecap="round" aria-hidden="true">
                    <path d="M4 12h16" /><path d="M4 6h16" /><path d="M4 18h16" />
                </svg>
                <svg class="hidden h-5 w-5" data-public-nav-icon-close viewBox="0 0 24 24" fill="none"
                    stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                    <path d="M18 6 6 18" /><path d="m6 6 12 12" />
                </svg>
            </button>
        </div>

        <nav id="public-mobile-nav" data-public-nav-panel aria-label="{{ __('public.nav.menu') }}"
            class="jf-mobile-nav-panel jf-safe-x border-t border-zinc-200 bg-white dark:border-white/10 dark:bg-black lg:hidden">
            <div class="mx-auto flex max-w-lg flex-col gap-1 px-4 py-4">
                @foreach ($navLinks as $href => $label)
                    <a href="{{ $href }}"
                        class="flex min-h-11 items-center rounded-xl px-3 text-base font-medium text-zinc-800 hover:bg-zinc-100 dark:text-white/85 dark:hover:bg-white/5">{{ $label }}</a>
                @endforeach
                <div class="mt-2 flex flex-col gap-3 border-t border-zinc-200 pt-4 dark:border-white/10">
                    @guest('member')
                        <x-ui.button :href="$membershipCta" variant="primary" size="lg" class="w-full">
                            {{ __('public.nav.membership_cta') }}
                        </x-ui.button>
                    @endguest
                    <x-public.locale-switcher inline />
                    <button type="button" data-theme-toggle
                        class="min-h-11 rounded-xl border border-zinc-200 px-3 text-sm font-medium text-zinc-700 dark:border-white/10 dark:text-white/75"
                        aria-label="{{ __('public.ui.toggle_theme') }}">
                        <span class="hidden dark:inline">{{ __('public.ui.light_mode') }}</span>
                        <span class="dark:hidden">{{ __('public.ui.dark_mode') }}</span>
                    </button>
                </div>
            </div>
        </nav>
    </header>

    <main id="main" tabindex="-1" class="jf-safe-x focus:outline-none">
        {{ $slot }}
    </main>

    <footer class="border-t border-zinc-200 bg-zinc-100 dark:border-white/8 dark:bg-canvas">
        <div class="jf-safe-x jf-safe-b mx-auto max-w-7xl px-4 py-12 sm:px-6 sm:py-16 lg:px-8">
            <div class="grid grid-cols-1 gap-10 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <div class="flex items-center gap-2.5">
                        <x-application-mark class="h-8 w-8 shrink-0" />
                        <span class="jf-display font-extrabold tracking-tight text-zinc-900 dark:text-white">Julius Fitness</span>
                    </div>
                    <p class="mt-4 max-w-xs text-sm leading-relaxed text-zinc-600 dark:text-white/55">
                        {{ __('public.footer.tagline') }}
                    </p>
                </div>
                <div>
                    <h2 class="text-sm font-semibold text-zinc-900 dark:text-white">{{ __('public.footer.gym') }}</h2>
                    <ul class="mt-3 text-sm text-zinc-600 dark:text-white/65">
                        @foreach ($navLinks as $href => $label)
                            <li><a href="{{ $href }}" class="inline-block py-1.5 hover:text-zinc-900 dark:hover:text-white">{{ $label }}</a></li>
                        @endforeach
                    </ul>
                </div>
                <div>
                    <h2 class="text-sm font-semibold text-zinc-900 dark:text-white">{{ __('public.footer.hours_title') }}</h2>
                    <ul class="mt-3 space-y-2 text-sm tabular-nums text-zinc-600 dark:text-white/65">
                        <li>{{ __('public.footer.hours.weekdays', ['hours' => $openingHours['weekdays']]) }}</li>
                        <li>{{ __('public.footer.hours.saturday', ['hours' => $openingHours['saturday']]) }}</li>
                        <li>{{ __('public.footer.hours.sunday', ['hours' => $openingHours['sunday']]) }}</li>
                    </ul>
                </div>
                <div>
                    <h2 class="text-sm font-semibold text-zinc-900 dark:text-white">{{ __('public.footer.support') }}</h2>
                    <ul class="mt-3 text-sm text-zinc-600 dark:text-white/65">
                        @if ($contact->phone)
                            <li><a href="{{ $contact->phoneUrl() }}" class="inline-block py-1.5 hover:text-zinc-900 dark:hover:text-white">{{ $contact->phone }}</a></li>
                        @endif
                        @if ($contact->email)
                            <li><a href="mailto:{{ $contact->email }}" class="inline-block break-all py-1.5 hover:text-zinc-900 dark:hover:text-white">{{ $contact->email }}</a></li>
                        @endif
                        @if ($contact->address)
                            <li><a href="{{ $contact->mapUrl() }}" target="_blank" rel="noopener" class="inline-block py-1.5 hover:text-zinc-900 dark:hover:text-white">{{ $contact->address }}</a></li>
                        @endif
                        <li><a href="{{ route('member.login') }}" class="inline-block py-1.5 hover:text-zinc-900 dark:hover:text-white">{{ __('public.site.member_login') }}</a></li>
                    </ul>
                </div>
            </div>
            <p class="mt-10 border-t border-zinc-200 pt-8 text-sm text-zinc-500 dark:border-white/8 dark:text-white/45">
                &copy; {{ date('Y') }} Julius Fitness Gym
            </p>
        </div>
    </footer>

    <script>
        (() => {
            const toggle = document.querySelector('[data-public-nav-toggle]');
            const panel = document.querySelector('[data-public-nav-panel]');

            if (!toggle || !panel) return;

            const setOpen = (open) => {
                panel.classList.toggle('is-open', open);
                toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
                toggle.querySelector('[data-public-nav-icon-open]')?.classList.toggle('hidden', open);
                toggle.querySelector('[data-public-nav-icon-close]')?.classList.toggle('hidden', !open);
                document.body.classList.toggle('overflow-hidden', open);
            };

            toggle.addEventListener('click', () => setOpen(!panel.classList.contains('is-open')));
            panel.querySelectorAll('a').forEach((link) => link.addEventListener('click', () => setOpen(false)));

            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape' && panel.classList.contains('is-open')) {
                    setOpen(false);
                    toggle.focus();
                }
            });

            window.matchMedia('(min-width: 1024px)').addEventListener('change', (event) => {
                if (event.matches) setOpen(false);
            });
        })();
    </script>
</body>

</html>
