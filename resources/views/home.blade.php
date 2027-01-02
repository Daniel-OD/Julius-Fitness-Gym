@php
    $serviceKeys = ['personal', 'groups', 'circuit', 'strength'];
    $serviceIcons = [
        'strength' => '<path d="M14.4 14.4 9.6 9.6" /><path d="M18.657 21.485a2 2 0 1 1-2.829-2.828l-1.767 1.768a2 2 0 1 1-2.829-2.829l6.364-6.364a2 2 0 1 1 2.829 2.829l-1.768 1.767a2 2 0 1 1 2.828 2.829z" /><path d="m21.5 21.5-1.4-1.4" /><path d="M3.9 3.9 2.5 2.5" /><path d="M6.404 12.768a2 2 0 1 1-2.829-2.829l1.768-1.767a2 2 0 1 1-2.828-2.829l2.828-2.828a2 2 0 1 1 2.829 2.828l1.767-1.768a2 2 0 1 1 2.829 2.829z" />',
        'groups' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" /><circle cx="9" cy="7" r="4" /><path d="M22 21v-2a4 4 0 0 0-3-3.87" /><path d="M16 3.13a4 4 0 0 1 0 7.75" />',
        'personal' => '<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z" /><path d="m9 12 2 2 4-4" />',
        'circuit' => '<path d="m17 2 4 4-4 4" /><path d="M3 11v-1a4 4 0 0 1 4-4h14" /><path d="m7 22-4-4 4-4" /><path d="M21 13v1a4 4 0 0 1-4 4H3" />',
    ];

    $services = collect($serviceKeys)->map(fn (string $key): array => [
        'title' => __("public.services.items.{$key}.title"),
        'desc' => __("public.services.items.{$key}.desc"),
        'icon' => $serviceIcons[$key],
    ])->all();

    $startSteps = trans('public.start.steps');

    $schedule = trans('public.schedule.rows');

    $member = auth('member')->user();
    $hasQr = (bool) $member?->hasQrAccess();

    $plansSectionHref = $member ? route('member.plans') : '#abonamente';

    // The main and second button under the headline, depending on who is looking.
    [$heroPrimary, $heroSecondary] = match (true) {
        $hasQr => [
            [route('member.qr.show'), __('public.hero.cta_qr')],
            [route('member.dashboard'), __('public.nav.portal')],
        ],
        $member && ! $member->hasVerifiedEmail() => [
            [route('member.dashboard'), __('public.nav.portal')],
            ['#servicii', __('public.hero.cta_explore')],
        ],
        default => [
            [$plansSectionHref, __($member ? 'public.hero.cta_choose' : 'public.hero.cta_start')],
            ['#servicii', __('public.hero.cta_explore')],
        ],
    };

    $planSignupUrl = fn ($plan) => auth('member')->check()
        ? route('member.plans')
        : (\App\Support\PublicSignup::open() ? route('member.register', ['plan' => $plan->id]) : route('member.login'));

    $planPeriod = fn ($plan) => match (true) {
        ($plan->days ?? 0) <= 1 => __('public.plans.per_visit'),
        ($plan->days ?? 0) >= 28 && $plan->days <= 31 => __('public.plans.per_month'),
        default => __('public.plans.per_days', ['days' => $plan->days]),
    };
@endphp

<x-layouts.public :title="__('public.meta.title')">
    <section class="relative flex min-h-screen flex-col items-center justify-center overflow-hidden">
        <div class="absolute inset-0 jf-hero-gradient"></div>
        <div class="absolute inset-0 jf-hero-noise opacity-60"></div>
        <div class="jf-hero-vignette absolute inset-0"></div>

        <div class="relative z-10 mx-auto max-w-5xl px-4 pb-24 pt-[max(5rem,calc(env(safe-area-inset-top,0px)+4rem))] text-center sm:px-6 sm:pb-32 sm:pt-28">
            <p class="text-xs font-semibold uppercase tracking-[0.35em] text-zinc-600 dark:text-white/55">{{ __('public.hero.eyebrow') }}</p>
            <h1 class="text-balance mt-6 text-4xl font-extrabold leading-[1.05] tracking-tight text-zinc-900 sm:text-6xl lg:text-8xl dark:text-white">
                {{ __('public.hero.title_train') }}<br>
                <span class="text-brand-600 dark:text-brand-400">{{ __('public.hero.title_transform') }}</span>
            </h1>
            <p class="mx-auto mt-8 max-w-xl text-lg leading-relaxed text-zinc-600 sm:text-xl dark:text-white/55">
                {{ __('public.hero.subtitle') }}
            </p>
            <div class="mt-12 flex flex-col items-center justify-center gap-4 sm:flex-row">
                <x-ui.button :href="$heroPrimary[0]" variant="primary" size="lg">
                    {{ $heroPrimary[1] }}
                </x-ui.button>
                <x-ui.button :href="$heroSecondary[0]" variant="secondary" size="lg">
                    {{ $heroSecondary[1] }}
                </x-ui.button>
            </div>
        </div>

        <a href="#servicii"
            class="absolute bottom-10 left-1/2 z-10 flex -translate-x-1/2 flex-col items-center gap-2 text-zinc-600 transition-colors duration-200 hover:text-zinc-900 dark:text-white/55 dark:hover:text-white"
            aria-label="{{ __('public.ui.scroll') }}">
            <span class="text-[11px] font-medium uppercase tracking-[0.25em]">{{ __('public.ui.scroll') }}</span>
            <svg class="h-5 w-5 animate-bounce" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="m6 9 6 6 6-6" />
            </svg>
        </a>
    </section>

    @unless ($hasQr)
        <section class="border-y border-zinc-200 bg-zinc-100 dark:border-white/8 dark:bg-canvas">
            <div class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8">
                <h2 class="jf-reveal text-center text-2xl font-bold tracking-tight text-zinc-900 sm:text-3xl dark:text-white">{{ __('public.start.title') }}</h2>
                <ol class="mx-auto mt-10 grid max-w-5xl grid-cols-1 gap-8 sm:grid-cols-3">
                    @foreach ($startSteps as $step)
                        <li class="jf-reveal flex gap-4 sm:flex-col sm:items-center sm:text-center" style="transition-delay: {{ $loop->index * 60 }}ms">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full border border-brand-500/25 bg-brand-500/10 text-base font-bold text-brand-700 dark:text-brand-400" aria-hidden="true">{{ $loop->iteration }}</span>
                            <div>
                                <h3 class="font-semibold text-zinc-900 dark:text-white">{{ $step['title'] }}</h3>
                                <p class="mt-1 text-sm text-zinc-600 dark:text-white/55">{{ $step['desc'] }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>
    @endunless

    <section id="servicii" class="mx-auto max-w-7xl scroll-mt-24 px-4 py-28 sm:px-6 lg:px-8">
        <div class="jf-reveal mx-auto max-w-2xl text-center">
            <h2 class="text-4xl font-bold tracking-tight text-zinc-900 sm:text-5xl dark:text-white">{{ __('public.services.title') }}</h2>
            <p class="mt-5 text-lg text-zinc-600 dark:text-white/50">{{ __('public.services.subtitle') }}</p>
        </div>

        <div class="mt-16 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($services as $service)
                <x-ui.card class="jf-reveal" style="transition-delay: {{ $loop->index * 80 }}ms">
                    <span class="flex h-11 w-11 items-center justify-center rounded-full border border-brand-500/25 bg-brand-500/10 text-brand-500 dark:text-brand-400">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                            stroke-linecap="round" stroke-linejoin="round">
                            {!! $service['icon'] !!}
                        </svg>
                    </span>
                    <h3 class="mt-5 text-base font-semibold text-zinc-900 dark:text-white">{{ $service['title'] }}</h3>
                    <p class="mt-2 text-sm leading-relaxed text-zinc-600 dark:text-white/55">{{ $service['desc'] }}</p>
                </x-ui.card>
            @endforeach
        </div>
    </section>

    <section id="program" class="scroll-mt-24 border-t border-zinc-200 bg-zinc-50 py-28 dark:border-white/8 dark:bg-black">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="jf-reveal mx-auto max-w-2xl text-center">
                <h2 class="text-4xl font-bold tracking-tight text-zinc-900 sm:text-5xl dark:text-white">{{ __('public.schedule.title') }}</h2>
                <p class="mt-5 text-lg text-zinc-600 dark:text-white/50">{{ __('public.schedule.subtitle') }}</p>
            </div>

            <div class="jf-reveal mx-auto mt-14 max-w-3xl overflow-hidden rounded-2xl border border-zinc-200 bg-white shadow-sm dark:border-white/8 dark:bg-surface-elevated dark:shadow-none">
                @foreach ($schedule as $row)
                    <div class="flex flex-col gap-2 border-b border-zinc-100 px-6 py-6 last:border-b-0 sm:flex-row sm:items-center sm:justify-between dark:border-white/6">
                        <div>
                            <p class="font-semibold text-zinc-900 dark:text-white">{{ $row['days'] }}</p>
                            <p class="mt-1 text-sm text-zinc-600 dark:text-white/55">{{ $row['note'] }}</p>
                        </div>
                        <p class="text-xl font-bold tabular-nums tracking-tight text-brand-700 dark:text-brand-400">{{ $row['hours'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <section id="abonamente" class="mx-auto max-w-7xl scroll-mt-24 px-4 py-28 sm:px-6 lg:px-8">
        <div class="jf-reveal mx-auto max-w-2xl text-center">
            <h2 class="text-4xl font-bold tracking-tight text-zinc-900 sm:text-5xl dark:text-white">{{ __('public.plans.title') }}</h2>
            <p class="mt-5 text-lg text-zinc-600 dark:text-white/50">{{ __('public.plans.subtitle') }}</p>
        </div>

        @if ($plans->isEmpty())
            <p class="jf-reveal mt-16 text-center text-sm text-zinc-600 dark:text-white/50">
                {{ __('public.plans.no_plans') }}
            </p>
        @else
            <div @class([
                'mt-16 grid grid-cols-1 gap-5',
                'lg:grid-cols-2' => $plans->count() === 2,
                'lg:grid-cols-3' => $plans->count() !== 2,
            ])>
                @foreach ($plans as $plan)
                    @php $highlight = $plan->id === $highlightPlanId; @endphp
                    <div
                        class="jf-reveal relative flex flex-col rounded-2xl border p-8 transition-all duration-200 {{ $highlight ? 'border-brand-500/40 bg-brand-500/5 jf-glow-accent' : 'border-zinc-200 bg-white hover:border-zinc-300 dark:border-white/8 dark:bg-surface-elevated dark:hover:border-white/15' }}"
                        style="transition-delay: {{ $loop->index * 80 }}ms">
                        @if ($highlight)
                            <span class="absolute -top-3 left-1/2 -translate-x-1/2">
                                <x-ui.badge color="brand">{{ __('public.plans.popular') }}</x-ui.badge>
                            </span>
                        @endif
                        <h3 class="text-lg font-semibold text-zinc-900 dark:text-white">{{ $plan->name }}</h3>
                        <div class="mt-5 flex items-baseline gap-1">
                            <span class="text-5xl font-extrabold tracking-tight text-zinc-900 dark:text-white">
                                {{ number_format((float) $plan->amount, 0, ',', '.') }}
                            </span>
                            <span class="text-sm font-medium text-zinc-600 dark:text-white/55">{{ __('public.ui.currency') }} {{ $planPeriod($plan) }}</span>
                        </div>
                        <ul class="mt-8 flex-1 space-y-3 text-sm text-zinc-600 dark:text-white/55">
                            @if (filled($plan->description))
                                <li class="flex items-start gap-2">
                                    <svg class="mt-0.5 h-4 w-4 shrink-0 text-brand-400" viewBox="0 0 24 24" fill="none"
                                        stroke="currentColor" stroke-width="2.5" stroke-linecap="round"
                                        stroke-linejoin="round">
                                        <path d="M20 6 9 17l-5-5" />
                                    </svg>
                                    {{ $plan->description }}
                                </li>
                            @endif
                            <li class="flex items-start gap-2">
                                <svg class="mt-0.5 h-4 w-4 shrink-0 text-brand-400" viewBox="0 0 24 24" fill="none"
                                    stroke="currentColor" stroke-width="2.5" stroke-linecap="round"
                                    stroke-linejoin="round">
                                    <path d="M20 6 9 17l-5-5" />
                                </svg>
                                {{ $plan->days }} {{ (int) $plan->days === 1 ? __('public.plans.day') : __('public.plans.days') }}
                            </li>
                        </ul>
                        <div class="mt-10">
                            <x-ui.button :href="$planSignupUrl($plan)" :variant="$highlight ? 'primary' : 'secondary'" size="lg"
                                class="w-full">
                                {{ __('public.plans.choose_named', ['name' => $plan->name]) }}
                            </x-ui.button>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    <section id="contact" class="scroll-mt-24 px-4 pb-28 sm:px-6 lg:px-8">
        <div class="jf-reveal mx-auto max-w-5xl overflow-hidden rounded-3xl border border-zinc-200 bg-white px-6 py-20 text-center sm:px-14 dark:border-white/10 dark:bg-surface-elevated">
            <h2 class="text-4xl font-bold tracking-tight text-zinc-900 sm:text-5xl dark:text-white">{{ __($hasQr ? 'public.cta.member_title' : 'public.cta.title') }}</h2>
            <p class="mx-auto mt-5 max-w-lg text-lg text-zinc-600 dark:text-white/50">
                {{ __($hasQr ? 'public.cta.member_subtitle' : (\App\Support\PublicSignup::open() ? 'public.cta.subtitle' : 'public.cta.subtitle_closed')) }}
            </p>
            <p class="mt-6 text-base font-medium text-zinc-900 dark:text-white">
                {{ \App\Support\GymProfile::address() }}<br>
                <a href="{{ \App\Support\GymProfile::mapUrl() }}" target="_blank" rel="noopener noreferrer"
                    class="text-brand-700 underline underline-offset-4 dark:text-brand-400">{{ __('public.cta.view_map') }}</a>
            </p>
            <div class="mt-10 flex flex-wrap items-center justify-center gap-4">
                <x-ui.button :href="$hasQr ? route('member.dashboard') : $plansSectionHref" variant="primary" size="lg">
                    {{ __($hasQr ? 'public.nav.portal' : 'public.plans.cta_now') }}
                </x-ui.button>
                @foreach (\App\Support\GymProfile::phones() as $phone)
                    <x-ui.button :href="'tel:'.preg_replace('/[^0-9+]/', '', $phone)" variant="secondary" size="lg">
                        {{ __('public.cta.call_us') }}: {{ $phone }}
                    </x-ui.button>
                @endforeach
            </div>
        </div>
    </section>
</x-layouts.public>
