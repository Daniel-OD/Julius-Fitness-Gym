@php
    $serviceIcons = [
        'strength' => '<path d="M14.4 14.4 9.6 9.6" /><path d="M18.657 21.485a2 2 0 1 1-2.829-2.828l-1.767 1.768a2 2 0 1 1-2.829-2.829l6.364-6.364a2 2 0 1 1 2.829 2.829l-1.768 1.767a2 2 0 1 1 2.828 2.829z" /><path d="m21.5 21.5-1.4-1.4" /><path d="M3.9 3.9 2.5 2.5" /><path d="M6.404 12.768a2 2 0 1 1-2.829-2.829l1.768-1.767a2 2 0 1 1-2.828-2.829l2.828-2.828a2 2 0 1 1 2.829 2.828l1.767-1.768a2 2 0 1 1 2.829 2.829z" />',
        'groups' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" /><circle cx="9" cy="7" r="4" /><path d="M22 21v-2a4 4 0 0 0-3-3.87" /><path d="M16 3.13a4 4 0 0 1 0 7.75" />',
        'personal' => '<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z" /><path d="m9 12 2 2 4-4" />',
        'recovery' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10" />',
        'cardio' => '<path d="M22 12h-2.48a2 2 0 0 0-1.93 1.46l-2.35 8.36a.25.25 0 0 1-.48 0L9.24 2.18a.25.25 0 0 0-.48 0l-2.35 8.36A2 2 0 0 1 4.49 12H2" />',
        'nutrition' => '<path d="M2.27 21.7s9.87-3.5 12.73-6.36a4.5 4.5 0 0 0-6.36-6.37C5.77 11.84 2.27 21.7 2.27 21.7zM8.64 14l-2.05-2.04M15.34 15l-2.46-2.46" /><path d="M22 9s-1.3-2-3.5-2C16.86 7 15 9 15 9s1.3 2 3.5 2S22 9 22 9z" /><path d="M15 2s-2 1.3-2 3.5S15 9 15 9s2-1.3 2-3.5S15 2 15 2z" />',
    ];

    $isMember = auth('member')->check();
    $plansSectionHref = $isMember ? route('member.plans') : '#abonamente';

    $planSignupUrl = fn ($plan) => $isMember
        ? route('member.plans')
        : route('member.register', ['plan' => $plan->id]);

    $planPeriod = fn ($plan) => match (true) {
        ($plan->days ?? 0) <= 1 => __('public.plans.per_visit'),
        ($plan->days ?? 0) <= 31 => __('public.plans.per_month'),
        default => __('public.plans.per_days', ['days' => $plan->days]),
    };

    $planPrice = fn ($plan) => number_format(
        (float) $plan->amount,
        fmod((float) $plan->amount, 1.0) === 0.0 ? 0 : 2,
        ',',
        '.',
    );

    $today = now(\App\Support\AppConfig::timezone());
    $schedule = \App\Support\OpeningHours::rows();
    // Rows in public.schedule.rows: Monday to Friday, Saturday, Sunday.
    $todayRowIndex = match ($today->dayOfWeek) {
        0 => 2,
        6 => 1,
        default => 0,
    };
    $todayRow = $schedule[$todayRowIndex] ?? null;

    $weekDays = collect([1, 2, 3, 4, 5, 6, 0])->mapWithKeys(fn (int $day): array => [
        $day => \Illuminate\Support\Str::ucfirst(
            $today->copy()->startOfWeek(\Carbon\CarbonInterface::MONDAY)->addDays(($day + 6) % 7)->translatedFormat('l'),
        ),
    ]);
    $classesByDay = $gymSchedule->map(fn ($slots) => collect($slots)->sortBy('start_time')->values());
    $todayClasses = $classesByDay->get($today->dayOfWeek, collect());
    $hasClasses = $gymSchedule->isNotEmpty();

    $contact = \App\Support\PublicContact::current();

    // Everything below comes from real data; a section with nothing to show is left out.
    $allSlots = $classesByDay->flatten(1);
    $trainers = $allSlots->filter(fn (array $slot): bool => filled($slot['instructor']))
        ->groupBy('instructor')
        ->map(fn ($slots) => $slots->pluck('name')->unique()->sort()->values());
    $stats = collect([
        'classes' => $allSlots->count(),
        'trainers' => $trainers->count(),
    ])->filter();

    $rowDays = [[1, 2, 3, 4, 5], [6], [0]];
    $classNote = fn (int $row): string => collect($rowDays[$row] ?? [])
        ->flatMap(fn (int $day) => $classesByDay->get($day, collect())->pluck('start_time'))
        ->unique()->sort()->implode(' · ');

    $website = (array) data_get(\App\Helpers\Helpers::getSettings(), 'general', []);
    $photoUrl = fn (string $path): string => asset('storage/'.$path);
    $heroImage = collect($website['hero_image'] ?? [])->filter()->first();
    $gallery = collect($website['gallery'] ?? [])->filter()->values();
    $faq = collect($website['faq'] ?? [])
        ->filter(fn ($item): bool => filled($item['question'] ?? null) && filled($item['answer'] ?? null))
        ->values();

    $sectionTitle = 'jf-display text-3xl font-extrabold tracking-tight text-zinc-900 sm:text-4xl dark:text-white';
    $sectionLead = 'mt-3 text-base text-zinc-600 sm:text-lg dark:text-white/65';
    $section = 'scroll-mt-20 py-16 sm:py-24';
    $container = 'mx-auto max-w-7xl px-0 sm:px-2 lg:px-4';
@endphp

<x-layouts.public :title="__('public.meta.title')" :has-classes="$hasClasses">
    <section class="relative -mx-4 overflow-hidden">
        <div class="jf-hero-gradient absolute inset-0"></div>
        <div class="jf-hero-noise absolute inset-0 opacity-60"></div>

        <div class="relative mx-auto grid max-w-7xl items-center gap-10 px-4 pb-14 pt-[calc(env(safe-area-inset-top,0px)+5.5rem)] sm:px-6 sm:pb-20 sm:pt-32 lg:grid-cols-[minmax(0,1.2fr)_minmax(0,1fr)] lg:gap-16 lg:px-8">
            <div>
                <h1 class="jf-display break-words text-[clamp(2.25rem,10vw,4.5rem)] font-black leading-[1.02] tracking-tight text-zinc-900 lg:text-[3.5rem] xl:text-7xl dark:text-white">
                    {{ __('public.hero.title_train') }}<br>
                    <span class="text-brand-600 dark:text-brand-400">{{ __('public.hero.title_transform') }}</span>
                </h1>
                <p class="mt-6 max-w-xl text-lg leading-relaxed text-zinc-700 sm:text-xl dark:text-white/70">
                    {{ __('public.hero.subtitle') }}
                </p>
                <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                    <x-ui.button :href="$plansSectionHref" variant="primary" size="lg">
                        {{ __('public.hero.cta_start') }}
                    </x-ui.button>
                    <x-ui.button :href="$hasClasses ? '#clase' : '#program'" variant="secondary" size="lg">
                        {{ __('public.hero.cta_explore') }}
                    </x-ui.button>
                </div>
            </div>

            <aside aria-labelledby="today-title"
                class="w-full rounded-3xl border border-white/10 bg-badge-navy p-5 text-badge-cream shadow-xl sm:p-7">
                <h2 id="today-title" class="jf-display text-xl font-extrabold tracking-tight">{{ __('public.site.today') }}</h2>
                <p class="mt-1 text-sm text-badge-cream/70">
                    <time datetime="{{ $today->toDateString() }}">{{ \Illuminate\Support\Str::ucfirst($today->translatedFormat('l, j F')) }}</time>
                </p>

                @if ($todayRow)
                    <div class="mt-5 border-t border-white/10 pt-5">
                        <p class="text-sm text-badge-cream/70">{{ __('public.site.today_hours') }}</p>
                        <p class="jf-display mt-1 text-4xl font-black tabular-nums tracking-tight text-brand-400">{{ $todayRow['hours'] }}</p>
                    </div>
                @endif

                @if ($hasClasses)
                    <div class="mt-5 border-t border-white/10 pt-5">
                        <h3 class="text-sm font-semibold">{{ __('public.site.today_classes') }}</h3>
                        @if ($todayClasses->isEmpty())
                            <p class="mt-2 text-sm text-badge-cream/70">{{ __('public.site.no_classes_today') }}</p>
                        @else
                            <ul class="mt-3 space-y-2">
                                @foreach ($todayClasses->take(4) as $slot)
                                    <li class="flex items-baseline gap-3 text-sm">
                                        <span class="w-12 shrink-0 font-bold tabular-nums">{{ $slot['start_time'] }}</span>
                                        <span class="min-w-0">
                                            <span class="font-semibold text-white">{{ $slot['name'] }}</span>
                                            @if ($slot['instructor'])
                                                <span class="block text-badge-cream/60">{{ $slot['instructor'] }}</span>
                                            @endif
                                        </span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                        <a href="#clase" class="mt-3 inline-block py-1.5 text-sm font-semibold text-brand-300 underline underline-offset-4 hover:text-white">{{ __('public.site.week_link') }}</a>
                    </div>
                @endif

                <div class="mt-5 flex flex-wrap gap-3 border-t border-white/10 pt-5">
                    @if ($contact->phone)
                        <a href="{{ $contact->phoneUrl() }}" class="inline-flex min-h-11 items-center rounded-full bg-badge-cream px-5 text-sm font-semibold text-badge-navy hover:bg-white">{{ __('public.cta.call_us') }}</a>
                    @endif
                    <a href="#contact" class="inline-flex min-h-11 items-center rounded-full border border-white/20 px-5 text-sm font-semibold text-badge-cream hover:bg-white/10">{{ __('public.nav.contact') }}</a>
                </div>
            </aside>
        </div>
    </section>

    @if ($stats->isNotEmpty())
        <section class="-mx-4 border-y border-zinc-200 bg-zinc-100 dark:border-white/8 dark:bg-canvas">
            <dl class="mx-auto flex max-w-7xl flex-wrap justify-center gap-x-16 gap-y-6 px-4 py-8 sm:px-6 lg:px-8">
                @foreach ($stats as $key => $value)
                    <div class="flex flex-col-reverse text-center">
                        <dt class="mt-1 text-sm text-zinc-600 dark:text-white/60">{{ __("public.stats.{$key}") }}</dt>
                        <dd class="jf-display text-2xl font-extrabold tracking-tight text-zinc-900 sm:text-3xl dark:text-white">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>
    @endif

    @if ($heroImage || $gallery->isNotEmpty())
        <section id="sala" class="{{ $section }}" aria-labelledby="gallery-title">
            <div class="{{ $container }}">
                <h2 id="gallery-title" class="{{ $sectionTitle }}">{{ __('public.gallery.title') }}</h2>
                @if ($heroImage)
                    <img src="{{ $photoUrl($heroImage) }}" alt="{{ __('public.gallery.main_alt') }}" decoding="async"
                        class="mt-10 aspect-video w-full rounded-3xl object-cover">
                @endif
                @if ($gallery->isNotEmpty())
                    <ul class="mt-5 grid grid-cols-2 gap-3 lg:grid-cols-4">
                        @foreach ($gallery as $path)
                            <li><img src="{{ $photoUrl($path) }}" alt="{{ __('public.gallery.alt', ['number' => $loop->iteration]) }}"
                                loading="lazy" decoding="async" class="aspect-[4/3] w-full rounded-2xl object-cover"></li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </section>
    @endif

    <section id="abonamente" class="{{ $section }}" aria-labelledby="plans-title">
        <div class="{{ $container }}">
            <div class="max-w-2xl">
                <h2 id="plans-title" class="{{ $sectionTitle }}">{{ __('public.plans.title') }}</h2>
                <p class="{{ $sectionLead }}">{{ __('public.plans.subtitle') }}</p>
            </div>

            @if ($plans->isEmpty())
                <p class="mt-10 rounded-2xl border border-dashed border-zinc-300 p-6 text-sm text-zinc-600 dark:border-white/15 dark:text-white/65">
                    {{ __('public.plans.no_plans') }}
                </p>
            @else
                <ul @class([
                    'mt-10 grid grid-cols-1 gap-5',
                    'md:grid-cols-2' => $plans->count() === 2,
                    'md:grid-cols-2 lg:grid-cols-3' => $plans->count() > 2,
                    'max-w-md' => $plans->count() === 1,
                ])>
                    @foreach ($plans as $plan)
                        @php $highlight = $plan->is_featured; @endphp
                        <li @class([
                            'flex flex-col rounded-2xl border p-6 sm:p-8',
                            'border-brand-500 bg-brand-500/5 ring-1 ring-brand-500' => $highlight,
                            'border-zinc-200 bg-white dark:border-white/10 dark:bg-surface-elevated' => ! $highlight,
                        ])>
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <h3 class="text-lg font-semibold text-zinc-900 dark:text-white">{{ $plan->name }}</h3>
                                @if ($highlight)
                                    <span class="rounded-full bg-brand-700 px-2.5 py-0.5 text-xs font-semibold text-white">{{ __('public.plans.popular') }}</span>
                                @endif
                            </div>
                            <p class="mt-4 flex flex-wrap items-baseline gap-x-2">
                                <span class="jf-display text-5xl font-black tracking-tight text-zinc-900 dark:text-white">{{ $planPrice($plan) }}</span>
                                <span class="text-sm font-medium text-zinc-600 dark:text-white/60">{{ __('public.ui.currency') }} {{ $planPeriod($plan) }}</span>
                            </p>
                            <div class="mt-4 flex-1 text-sm leading-relaxed text-zinc-600 dark:text-white/65">
                                @if (filled($plan->description))
                                    <p>{{ $plan->description }}</p>
                                @endif
                                <p class="mt-2 font-medium text-zinc-800 dark:text-white/80">{{ $plan->days }} {{ __('public.plans.days') }}</p>
                                @if (filled($plan->features))
                                    <ul class="mt-4 space-y-2" aria-label="{{ __('public.plans.includes') }}">
                                        @foreach ($plan->features as $feature)
                                            <li class="flex gap-2"><span class="text-brand-600 dark:text-brand-400" aria-hidden="true">✓</span><span>{{ $feature }}</span></li>
                                        @endforeach
                                    </ul>
                                @endif
                            </div>
                            <div class="mt-8">
                                <x-ui.button :href="$planSignupUrl($plan)" :variant="$highlight ? 'primary' : 'secondary'" size="lg"
                                    class="w-full text-center" :aria-label="__('public.plans.choose_named', ['name' => $plan->name])">
                                    {{ __('public.plans.choose') }}
                                </x-ui.button>
                            </div>
                        </li>
                    @endforeach
                </ul>

                @guest('member')
                    <div class="mt-12">
                        <h3 class="text-lg font-semibold text-zinc-900 dark:text-white">{{ __('public.site.join_title') }}</h3>
                        <ol class="mt-5 grid gap-6 md:grid-cols-3">
                            @foreach ([1, 2, 3] as $step)
                                <li class="flex gap-4">
                                    <span class="jf-display flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-badge-navy text-sm font-extrabold text-badge-cream dark:bg-badge-cream dark:text-badge-navy" aria-hidden="true">{{ $step }}</span>
                                    <div>
                                        <p class="font-semibold text-zinc-900 dark:text-white">{{ __("public.site.join_{$step}_title") }}</p>
                                        <p class="mt-1 text-sm leading-relaxed text-zinc-600 dark:text-white/65">{{ __("public.site.join_{$step}") }}</p>
                                    </div>
                                </li>
                            @endforeach
                        </ol>
                    </div>
                @endguest
            @endif
        </div>
    </section>

    @if ($hasClasses)
        <section id="clase" class="{{ $section }} border-t border-zinc-200 dark:border-white/8" aria-labelledby="classes-title">
            <div class="{{ $container }}" x-data="{ day: {{ $today->dayOfWeek }} }">
                <div class="max-w-2xl">
                    <h2 id="classes-title" class="{{ $sectionTitle }}">{{ __('public.classes.title') }}</h2>
                    <p class="{{ $sectionLead }}">{{ __('public.classes.subtitle') }}</p>
                </div>

                <div x-cloak class="mt-8 grid grid-cols-7 gap-1 lg:hidden" role="group" aria-label="{{ __('public.site.pick_day') }}">
                    @foreach ($weekDays as $day => $dayName)
                        <button type="button" @click="day = {{ $day }}" :aria-pressed="(day === {{ $day }}).toString()"
                            :class="day === {{ $day }} ? 'border-brand-500 bg-brand-500/10 text-zinc-900 dark:text-white' : 'border-zinc-200 text-zinc-600 dark:border-white/10 dark:text-white/60'"
                            class="flex min-h-12 flex-col items-center justify-center rounded-xl border text-xs font-semibold">
                            <span aria-hidden="true">{{ mb_substr($dayName, 0, 3) }}</span>
                            <span class="sr-only">{{ $dayName }}</span>
                            <span @class(['mt-1 h-1 w-1 rounded-full', 'bg-brand-500' => $classesByDay->has($day)]) aria-hidden="true"></span>
                        </button>
                    @endforeach
                </div>

                <div class="mt-5 space-y-4 lg:mt-10 lg:grid lg:grid-cols-7 lg:gap-3 lg:space-y-0">
                    @foreach ($weekDays as $day => $dayName)
                        @php $slots = $classesByDay->get($day, collect()); @endphp
                        <div x-show="day === {{ $day }}" @class([
                            'rounded-2xl border bg-white p-4 lg:block! lg:p-3 dark:bg-surface-elevated',
                            'border-brand-500/60' => $day === $today->dayOfWeek,
                            'border-zinc-200 dark:border-white/8' => $day !== $today->dayOfWeek,
                        ])>
                            <h3 class="text-sm font-bold text-zinc-900 dark:text-white">
                                {{ $dayName }}
                                @if ($day === $today->dayOfWeek)
                                    <span class="block text-xs font-semibold text-brand-700 dark:text-brand-400">{{ __('public.site.today_tag') }}</span>
                                @endif
                            </h3>
                            @if ($slots->isEmpty())
                                <p class="mt-3 text-sm text-zinc-500 lg:text-xs dark:text-white/45">{{ __('public.site.no_classes_day') }}</p>
                            @else
                                <ul class="mt-3 space-y-2">
                                    @foreach ($slots as $slot)
                                        <li class="rounded-lg border-l-4 bg-zinc-50 p-3 text-sm lg:p-2 lg:text-xs dark:bg-white/5"
                                            style="border-left-color: {{ $slot['color'] ?? '#ff5a1f' }}">
                                            <p class="font-bold tabular-nums text-zinc-900 dark:text-white">{{ $slot['start_time'] }}</p>
                                            <p class="break-words font-semibold text-zinc-800 dark:text-zinc-100">{{ $slot['name'] }}</p>
                                            @if ($slot['instructor'])
                                                <p class="text-zinc-600 dark:text-zinc-400">{{ $slot['instructor'] }}</p>
                                            @endif
                                            @if ($slot['location'])
                                                <p class="text-zinc-500 dark:text-zinc-500">{{ $slot['location'] }}</p>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    @endforeach
                </div>

                <div class="mt-8">
                    <x-ui.button :href="route('member.classes.index')" variant="secondary" size="lg" class="w-full text-center sm:w-auto">
                        {{ $isMember ? __('public.classes.view_full_schedule') : __('public.site.sign_in_to_book') }}
                    </x-ui.button>
                </div>
            </div>
        </section>
    @endif

    <section id="program" class="{{ $section }} -mx-4 border-t border-zinc-200 bg-zinc-100 px-4 dark:border-white/8 dark:bg-canvas" aria-labelledby="hours-title">
        <div class="mx-auto grid max-w-7xl gap-8 sm:px-2 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.5fr)] lg:px-4">
            <div>
                <h2 id="hours-title" class="{{ $sectionTitle }}">{{ __('public.schedule.title') }}</h2>
                <p class="{{ $sectionLead }}">{{ __('public.schedule.subtitle') }}</p>
            </div>

            <ul class="overflow-hidden rounded-2xl border border-zinc-200 bg-white dark:border-white/8 dark:bg-surface-elevated">
                @foreach ($schedule as $index => $row)
                    <li @class([
                        'flex flex-col gap-2 border-b border-zinc-100 px-5 py-5 last:border-b-0 sm:flex-row sm:items-center sm:justify-between sm:px-6 dark:border-white/6',
                        'bg-brand-500/8' => $index === $todayRowIndex,
                    ])>
                        <div>
                            <p class="font-semibold text-zinc-900 dark:text-white">
                                {{ $row['days'] }}
                                @if ($index === $todayRowIndex)
                                    <span class="ml-2 rounded-full bg-brand-700 px-2 py-0.5 text-xs text-white">{{ __('public.site.today_tag') }}</span>
                                @endif
                            </p>
                            <p class="mt-1 text-sm text-zinc-600 dark:text-white/60">{{ $row['note'] }}@if ($classNote($loop->index) !== '') · {{ __('public.site.classes') }}: {{ $classNote($loop->index) }}@endif</p>
                        </div>
                        <p class="jf-display text-2xl font-extrabold tabular-nums tracking-tight text-zinc-900 dark:text-white">{{ $row['hours'] }}</p>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    <section id="servicii" class="{{ $section }}" aria-labelledby="services-title">
        <div class="{{ $container }}">
            <div class="max-w-2xl">
                <h2 id="services-title" class="{{ $sectionTitle }}">{{ __('public.services.title') }}</h2>
                <p class="{{ $sectionLead }}">{{ __('public.services.subtitle') }}</p>
            </div>

            @if ($services->isEmpty())
                <p class="mt-10 rounded-2xl border border-dashed border-zinc-300 p-6 text-sm text-zinc-600 dark:border-white/15 dark:text-white/65">
                    {{ __('public.site.no_services') }}
                </p>
            @endif

            <div class="mt-10 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($services as $service)
                    @php
                        $iconSvg = $serviceIcons[$service->icon ?? ''] ?? $serviceIcons['strength'];
                        $galleryImages = collect($service->images ?? [])->map(fn ($path) => asset('storage/' . $path))->values()->all();
                    @endphp
                    <div x-data="{ idx: 0, images: @js($galleryImages) }">
                        <x-ui.card class="h-full">
                            <span class="flex h-11 w-11 items-center justify-center rounded-full border border-brand-500/25 bg-brand-500/10 text-brand-600 dark:text-brand-400">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                    stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    {!! $iconSvg !!}
                                </svg>
                            </span>
                            <h3 class="mt-5 text-base font-semibold text-zinc-900 dark:text-white">{{ $service->name }}</h3>
                            <p class="mt-2 text-sm leading-relaxed text-zinc-600 dark:text-white/65">{{ $service->description }}</p>
                            @if ($galleryImages !== [])
                                <button type="button" @click="idx = 0; $refs.gallery.showModal()"
                                    aria-label="{{ __('public.site.view_photos', ['name' => $service->name]) }}"
                                    class="mt-3 inline-flex min-h-11 items-center gap-1.5 text-sm font-semibold text-brand-700 underline underline-offset-4 dark:text-brand-400">
                                    {{ count($galleryImages) }} {{ __('public.services.photos') }}
                                </button>
                            @endif
                        </x-ui.card>

                        @if ($galleryImages !== [])
                            <dialog x-ref="gallery" aria-label="{{ $service->name }}"
                                @click.self="$el.close()"
                                @keydown.arrow-left="idx = (idx - 1 + images.length) % images.length"
                                @keydown.arrow-right="idx = (idx + 1) % images.length"
                                class="m-auto w-[calc(100%-1.5rem)] max-w-4xl rounded-2xl bg-zinc-950 p-3 text-white backdrop:bg-black/85">
                                <div class="flex items-center justify-between gap-4 pb-3">
                                    <p class="min-w-0 truncate text-sm font-semibold">
                                        {{ $service->name }}
                                        <span class="ml-2 font-normal text-white/60"><span x-text="idx + 1"></span> / <span x-text="images.length"></span></span>
                                    </p>
                                    <button type="button" @click="$refs.gallery.close()" autofocus
                                        class="inline-flex min-h-11 shrink-0 items-center rounded-full bg-white/10 px-4 text-sm font-semibold hover:bg-white/20">
                                        {{ __('public.ui.close') }}
                                    </button>
                                </div>
                                <img :src="images[idx]" loading="lazy" decoding="async"
                                    :alt="@js(__('public.site.image_alt', ['name' => $service->name])).replace(':number', idx + 1)"
                                    class="aspect-[4/3] max-h-[65vh] w-full rounded-xl bg-zinc-900 object-contain" />
                                <div class="flex justify-between gap-3 pt-3" x-show="images.length > 1">
                                    <button type="button" @click="idx = (idx - 1 + images.length) % images.length"
                                        class="min-h-11 rounded-full border border-white/20 px-5 text-sm font-semibold hover:bg-white/10">{{ __('public.ui.prev') }}</button>
                                    <button type="button" @click="idx = (idx + 1) % images.length"
                                        class="min-h-11 rounded-full border border-white/20 px-5 text-sm font-semibold hover:bg-white/10">{{ __('public.ui.next') }}</button>
                                </div>
                            </dialog>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    @if ($trainers->isNotEmpty())
        <section id="antrenori" class="{{ $section }}" aria-labelledby="trainers-title">
            <div class="{{ $container }}">
                <h2 id="trainers-title" class="{{ $sectionTitle }}">{{ __('public.trainers.title') }}</h2>
                <ul class="mt-10 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($trainers as $name => $classNames)
                        <li class="rounded-2xl border border-zinc-200 bg-white p-6 dark:border-white/10 dark:bg-surface-elevated">
                            <h3 class="font-semibold text-zinc-900 dark:text-white">{{ $name }}</h3>
                            <p class="mt-2 text-sm text-zinc-600 dark:text-white/65">{{ $classNames->implode(', ') }}</p>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    @if ($faq->isNotEmpty())
        <section id="intrebari" class="{{ $section }}" aria-labelledby="faq-title">
            <div class="mx-auto max-w-3xl">
                <h2 id="faq-title" class="{{ $sectionTitle }}">{{ __('public.faq.title') }}</h2>
                <div class="mt-8 space-y-3">
                    @foreach ($faq as $item)
                        <details class="rounded-2xl border border-zinc-200 bg-white p-5 dark:border-white/10 dark:bg-surface-elevated">
                            <summary class="cursor-pointer font-semibold text-zinc-900 dark:text-white">{{ $item['question'] }}</summary>
                            <p class="mt-3 whitespace-pre-line text-sm leading-relaxed text-zinc-600 dark:text-white/65">{{ $item['answer'] }}</p>
                        </details>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <section id="contact" class="scroll-mt-20 pb-16 sm:pb-24" aria-labelledby="contact-title">
        <div class="mx-auto grid max-w-7xl gap-8 rounded-3xl border border-zinc-200 bg-white p-6 sm:p-12 lg:grid-cols-2 dark:border-white/10 dark:bg-surface-elevated">
            <div>
                <h2 id="contact-title" class="{{ $sectionTitle }}">{{ __('public.cta.title') }}</h2>
                <p class="{{ $sectionLead }}">{{ __('public.cta.subtitle') }}</p>
                <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:flex-wrap">
                    <x-ui.button :href="$plansSectionHref" variant="primary" size="lg">
                        {{ __('public.plans.cta_now') }}
                    </x-ui.button>
                    @if ($contact->phone)
                        <x-ui.button :href="$contact->phoneUrl()" variant="secondary" size="lg">
                            {{ __('public.cta.call_us') }}
                        </x-ui.button>
                    @endif
                </div>
            </div>
            <div>
                <h3 class="text-lg font-semibold text-zinc-900 dark:text-white">{{ __('public.site.contact_title') }}</h3>
                @if ($contact->isEmpty())
                    <p class="mt-3 text-sm text-zinc-600 dark:text-white/65">{{ __('public.site.visit') }}</p>
                    <a href="#program" class="mt-2 inline-block py-1.5 text-sm font-semibold text-brand-700 underline underline-offset-4 dark:text-brand-400">{{ __('public.schedule.title') }}</a>
                @else
                    <dl class="mt-4 space-y-4 text-sm">
                        @if ($contact->phone)
                            <div>
                                <dt class="text-zinc-500 dark:text-white/50">{{ __('public.site.phone') }}</dt>
                                <dd><a href="{{ $contact->phoneUrl() }}" class="inline-block py-1 text-base font-semibold text-zinc-900 dark:text-white">{{ $contact->phone }}</a></dd>
                            </div>
                        @endif
                        @if ($contact->email)
                            <div>
                                <dt class="text-zinc-500 dark:text-white/50">{{ __('public.site.email') }}</dt>
                                <dd><a href="mailto:{{ $contact->email }}" class="inline-block break-all py-1 text-base font-semibold text-zinc-900 dark:text-white">{{ $contact->email }}</a></dd>
                            </div>
                        @endif
                        @if ($contact->address)
                            <div>
                                <dt class="text-zinc-500 dark:text-white/50">{{ __('public.site.address') }}</dt>
                                <dd class="text-base font-semibold text-zinc-900 dark:text-white">{{ $contact->address }}</dd>
                                <dd><a href="{{ $contact->mapUrl() }}" target="_blank" rel="noopener" class="inline-block py-1.5 font-semibold text-brand-700 underline underline-offset-4 dark:text-brand-400">{{ __('public.site.directions') }}</a></dd>
                            </div>
                        @endif
                    </dl>
                @endif
            </div>
        </div>
    </section>
</x-layouts.public>
