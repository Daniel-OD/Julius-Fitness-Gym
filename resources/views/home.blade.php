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

    // Warm placeholders used wherever the owner has not uploaded a photo yet.
    $tints = [
        'from-[#6d3320] to-badge-navy',
        'from-badge-navy to-[#3a1f18]',
        'from-[#3d241b] to-badge-navy',
        'from-[#2c3a47] to-badge-navy',
    ];
    $cheapest = $plans->sortBy('amount')->first();
    $periods = ['morning' => [0, 12], 'noon' => [12, 17], 'evening' => [17, 24]];
    $btnMain = 'inline-flex min-h-13 items-center justify-center rounded-full bg-brand-500 px-6 py-3 text-center font-bold text-zinc-950 hover:bg-brand-400';
    $btnCream = 'inline-flex min-h-13 items-center justify-center rounded-full border-2 border-badge-cream px-6 py-3 text-center font-bold text-badge-cream hover:bg-badge-cream hover:text-badge-navy';
    $boardLink = 'mt-1 inline-block py-1.5 font-bold underline underline-offset-4';
@endphp

<x-layouts.public :title="__('public.meta.title')" :has-classes="$hasClasses">
    <section class="relative -mx-4 overflow-hidden bg-zinc-950 text-white">
        @if ($heroImage)
            <img src="{{ $photoUrl($heroImage) }}" alt="{{ __('public.gallery.main_alt') }}" fetchpriority="high" decoding="async"
                class="absolute inset-0 h-full w-full object-cover">
        @else
            <div class="absolute inset-0 bg-[radial-gradient(circle_at_75%_30%,rgb(255_138_102/0.55),transparent_42%),radial-gradient(circle_at_12%_35%,rgb(255_90_31/0.3),transparent_36%),linear-gradient(150deg,#16222e,#3a1f18_55%,#16222e)]" aria-hidden="true"></div>
            <div class="absolute -right-36 -top-16 h-96 w-96 rounded-full border-[12px] border-brand-500/70 lg:-right-40 lg:h-[40rem] lg:w-[40rem] lg:border-[18px]" aria-hidden="true"></div>
        @endif
        <div class="absolute inset-0 bg-linear-to-b from-black/20 via-black/55 to-zinc-950 lg:bg-linear-to-r lg:from-black/90 lg:via-black/55 lg:to-black/10" aria-hidden="true"></div>

        <div class="relative mx-auto max-w-7xl px-4 pb-24 pt-[calc(env(safe-area-inset-top,0px)+8rem)] sm:px-6 lg:px-8 lg:pb-40 lg:pt-44">
            <h1 class="jf-display max-w-[10ch] text-[clamp(2.75rem,13vw,6.75rem)] font-black leading-[0.95] tracking-tight">{{ __('public.hero.title') }}</h1>
            <p class="mt-5 max-w-lg text-lg leading-relaxed text-white/90">{{ __('public.hero.subtitle') }}</p>
            <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                <a href="{{ $plansSectionHref }}" class="{{ $btnMain }}">{{ __('public.hero.cta_plans') }}</a>
                @guest('member')
                    <a href="#prima-data" class="{{ $btnCream }}">{{ __('public.hero.cta_first') }}</a>
                @endguest
            </div>
        </div>
    </section>

    <div class="relative z-10 mx-auto -mt-14 max-w-7xl lg:-mt-24">
        <section aria-labelledby="today-title" class="overflow-hidden rounded-3xl bg-badge-cream text-badge-navy shadow-xl">
            <div class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1 bg-brand-500 px-5 py-4 text-zinc-950">
                <h2 id="today-title" class="font-semibold">
                    {{ __('public.site.today') }} ·
                    <time datetime="{{ $today->toDateString() }}">{{ \Illuminate\Support\Str::ucfirst($today->translatedFormat('l, j F')) }}</time>
                </h2>
                @if ($todayRow)
                    <p class="jf-display text-2xl font-black tabular-nums">{{ $todayRow['hours'] }}</p>
                @endif
            </div>

            <div class="grid divide-y divide-badge-navy/15 sm:grid-cols-2 lg:grid-flow-col lg:auto-cols-fr lg:grid-cols-none lg:divide-x lg:divide-y-0">
                @if ($hasClasses)
                    <div class="p-5 lg:p-6">
                        <h3 class="jf-display text-xl font-black">{{ __('public.site.today_classes') }}</h3>
                        @if ($todayClasses->isEmpty())
                            <p class="mt-1">{{ __('public.site.no_classes_today') }}</p>
                        @else
                            <ul class="mt-1 space-y-1">
                                @foreach ($todayClasses->take(3) as $slot)
                                    <li><span class="font-bold tabular-nums">{{ $slot['start_time'] }}</span> {{ $slot['name'] }}</li>
                                @endforeach
                            </ul>
                        @endif
                        <a href="#clase" class="{{ $boardLink }}">{{ __('public.site.week_link') }}</a>
                    </div>
                @endif
                @if ($contact->address)
                    <div class="p-5 lg:p-6">
                        <h3 class="jf-display text-xl font-black">{{ __('public.board.where') }}</h3>
                        <p class="mt-1">{{ $contact->address }}</p>
                        <a href="{{ $contact->mapUrl() }}" target="_blank" rel="noopener" class="{{ $boardLink }}">{{ __('public.site.directions') }}</a>
                    </div>
                @endif
                @if ($cheapest)
                    <div class="p-5 lg:p-6">
                        <h3 class="jf-display text-xl font-black">{{ __('public.board.price') }}</h3>
                        <p class="mt-1">{{ __('public.board.price_from', ['price' => $planPrice($cheapest).' '.__('public.ui.currency')]) }}</p>
                        <a href="{{ $plansSectionHref }}" class="{{ $boardLink }}">{{ __('public.board.compare') }}</a>
                    </div>
                @endif
                <div class="p-5 lg:p-6">
                    <h3 class="jf-display text-xl font-black">{{ __('public.board.how') }}</h3>
                    <p class="mt-1">{{ __('public.board.how_text') }}</p>
                    <a href="{{ $isMember ? route('member.plans') : '#prima-data' }}" class="{{ $boardLink }}">{{ __('public.board.steps') }}</a>
                </div>
            </div>
        </section>
    </div>

    @guest('member')
        <section id="prima-data" class="-mx-4 mt-16 scroll-mt-20 bg-badge-navy px-4 py-16 text-white sm:py-24" aria-labelledby="first-title">
            <div class="{{ $container }} grid gap-10 lg:grid-cols-2 lg:gap-20">
                <div>
                    <h2 id="first-title" class="jf-display text-3xl font-extrabold tracking-tight sm:text-4xl">{{ __('public.first.title') }}</h2>
                    <p class="mt-3 max-w-xl text-base text-white/75 sm:text-lg">{{ __('public.first.lead') }}</p>

                    <h3 class="mt-8 font-semibold">{{ __('public.goals.title') }}</h3>
                    <div class="mt-3 space-y-2">
                        @foreach (['strength' => '#servicii', 'tone' => $hasClasses ? '#clase' : '#servicii', 'mobility' => $hasClasses ? '#clase' : '#servicii', 'zero' => $plansSectionHref] as $goal => $target)
                            <details name="goal" class="rounded-2xl border border-white/15 px-5 open:border-badge-cream open:bg-white/5">
                                <summary class="min-h-12 cursor-pointer py-3 font-semibold">{{ __("public.goals.{$goal}.name") }}</summary>
                                <p class="text-sm leading-relaxed text-white/75">{{ __("public.goals.{$goal}.text") }}</p>
                                <a href="{{ $target }}" class="inline-block py-3 text-sm font-bold text-brand-300 underline underline-offset-4">{{ __("public.goals.{$goal}.link") }}</a>
                            </details>
                        @endforeach
                    </div>
                </div>
                <div>
                    <h3 class="text-lg font-semibold">{{ __('public.site.join_title') }}</h3>
                    <ol class="mt-6 space-y-7">
                        @foreach ([1, 2, 3] as $step)
                            <li class="flex gap-4">
                                <span class="jf-display flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-badge-cream text-xl font-black text-badge-navy" aria-hidden="true">{{ $step }}</span>
                                <div>
                                    <p class="jf-display text-lg font-extrabold">{{ __("public.site.join_{$step}_title") }}</p>
                                    <p class="mt-1 leading-relaxed text-white/75">{{ __("public.site.join_{$step}") }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                    <a href="#abonamente" class="{{ $btnMain }} mt-8">{{ __('public.hero.cta_plans') }}</a>
                </div>
            </div>
        </section>
    @endguest

    <section id="servicii" class="{{ $section }}" aria-labelledby="services-title">
        <div class="{{ $container }}">
            <div class="max-w-2xl">
                <h2 id="services-title" class="{{ $sectionTitle }}">{{ __('public.activities.title') }}</h2>
                <p class="{{ $sectionLead }}">{{ __('public.activities.lead') }}</p>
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
                            @if ($galleryImages !== [])
                                <img src="{{ $galleryImages[0] }}" alt="" loading="lazy" decoding="async" class="mb-5 aspect-[4/3] w-full rounded-2xl object-cover">
                            @else
                                <div class="mb-5 aspect-[4/3] w-full rounded-2xl bg-linear-to-br {{ $tints[$loop->index % 4] }}" aria-hidden="true"></div>
                            @endif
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

    @if ($hasClasses)
        <section id="clase" class="{{ $section }} border-t border-zinc-200 dark:border-white/8" aria-labelledby="classes-title">
            <div class="{{ $container }}" x-data="{ day: {{ $today->dayOfWeek }} }">
                <h2 id="classes-title" class="{{ $sectionTitle }}">{{ __('public.classes.title') }}</h2>
                <p class="{{ $sectionLead }}">{{ __('public.classes.subtitle') }}</p>

                <div x-cloak class="mt-8 grid grid-cols-7 gap-1 sm:gap-2" role="group" aria-label="{{ __('public.site.pick_day') }}">
                    @foreach ($weekDays as $day => $dayName)
                        <button type="button" @click="day = {{ $day }}" :aria-pressed="(day === {{ $day }}).toString()"
                            :class="day === {{ $day }} ? 'border-badge-cream bg-badge-cream text-badge-navy' : 'border-zinc-300 text-zinc-700 dark:border-white/12 dark:text-white/75'"
                            class="flex min-h-13 flex-col items-center justify-center rounded-xl border text-xs font-bold sm:text-sm">
                            <span aria-hidden="true">{{ mb_substr($dayName, 0, 2) }}</span>
                            <span class="sr-only">{{ $dayName }}</span>
                        </button>
                    @endforeach
                </div>

                @foreach ($weekDays as $day => $dayName)
                    @php $daySlots = $classesByDay->get($day, collect()); @endphp
                    <div x-show="day === {{ $day }}" class="mt-6">
                        <h3 class="text-lg font-bold text-zinc-900 dark:text-white">
                            {{ $dayName }}
                            @if ($day === $today->dayOfWeek)
                                <span class="ml-2 text-sm font-semibold text-brand-700 dark:text-brand-400">{{ __('public.site.today_tag') }}</span>
                            @endif
                        </h3>
                        @if ($daySlots->isEmpty())
                            <p class="mt-3 rounded-2xl bg-white p-5 text-zinc-600 dark:bg-surface-elevated dark:text-white/65">{{ __('public.site.no_classes_day') }}</p>
                        @endif
                        @foreach ($periods as $period => [$from, $to])
                            @php $slots = $daySlots->filter(fn (array $slot): bool => (int) $slot['start_time'] >= $from && (int) $slot['start_time'] < $to); @endphp
                            @continue($slots->isEmpty())
                            <h4 class="mt-5 text-sm font-semibold text-zinc-600 dark:text-white/60">{{ __("public.periods.{$period}") }}</h4>
                            <ul class="mt-2 grid gap-3 md:grid-cols-2">
                                @foreach ($slots as $slot)
                                    <li class="grid grid-cols-[4.5rem_1fr] gap-x-4 rounded-2xl border-l-4 bg-white p-4 dark:bg-surface-elevated"
                                        style="border-left-color: {{ $slot['color'] ?: '#ff5a1f' }}">
                                        <span class="jf-display text-lg font-black tabular-nums text-brand-700 dark:text-brand-300">{{ $slot['start_time'] }}</span>
                                        <div class="min-w-0">
                                            <p class="font-bold text-zinc-900 dark:text-white">{{ $slot['name'] }}</p>
                                            <p class="text-sm text-zinc-600 dark:text-white/65">{{ implode(' · ', array_filter([$slot['instructor'], $slot['location']])) }}</p>
                                            <p class="text-sm text-zinc-600 dark:text-white/65">
                                                {{ $slot['available'] > 0 ? __('app.classes.labels.spots_left', ['count' => $slot['available']]) : __('app.classes.labels.full') }}
                                            </p>
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        @endforeach
                    </div>
                @endforeach

                <div class="mt-8">
                    <x-ui.button :href="route('member.classes.index')" variant="secondary" size="lg" class="w-full text-center sm:w-auto">
                        {{ $isMember ? __('public.site.week_link') : __('public.site.sign_in_to_book') }}
                    </x-ui.button>
                </div>
            </div>
        </section>
    @endif

    <section id="abonamente" class="-mx-4 scroll-mt-20 bg-badge-cream px-4 py-16 text-badge-navy sm:py-24" aria-labelledby="plans-title">
        <div class="{{ $container }}">
            <h2 id="plans-title" class="jf-display text-3xl font-extrabold tracking-tight sm:text-4xl">{{ __('public.plans.title') }}</h2>
            <p class="mt-3 text-base text-badge-navy/80 sm:text-lg">{{ __('public.plans.subtitle') }}</p>

            @if ($plans->isEmpty())
                <p class="mt-10 rounded-2xl border border-dashed border-badge-navy/30 p-6">{{ __('public.plans.no_plans') }}</p>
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
                            'flex flex-col rounded-3xl border-2 p-6 sm:p-8',
                            'border-badge-navy bg-badge-navy text-badge-cream' => $highlight,
                            'border-badge-navy/15 bg-white/70' => ! $highlight,
                        ])>
                            @if ($highlight)
                                <span class="mb-3 self-start rounded-full bg-[#ffb199] px-3 py-0.5 text-sm font-bold text-badge-navy">{{ __('public.plans.popular') }}</span>
                            @endif
                            <h3 class="text-lg font-bold">{{ $plan->name }}</h3>
                            <p class="mt-3 flex flex-wrap items-baseline gap-x-2">
                                <span class="jf-display text-5xl font-black tracking-tight">{{ $planPrice($plan) }}</span>
                                <span class="text-sm font-medium">{{ __('public.ui.currency') }} {{ $planPeriod($plan) }}</span>
                            </p>
                            <div class="mt-4 flex-1 text-sm leading-relaxed">
                                @if (filled($plan->description))
                                    <p>{{ $plan->description }}</p>
                                @endif
                                <p class="mt-2 font-semibold">{{ $plan->days }} {{ __('public.plans.days') }}</p>
                                @if (filled($plan->features))
                                    <ul class="mt-4 space-y-2" aria-label="{{ __('public.plans.includes') }}">
                                        @foreach ($plan->features as $feature)
                                            <li class="flex gap-2 border-t border-current/20 pt-2"><span aria-hidden="true">✓</span><span>{{ $feature }}</span></li>
                                        @endforeach
                                    </ul>
                                @endif
                            </div>
                            <a href="{{ $planSignupUrl($plan) }}" aria-label="{{ __('public.plans.choose_named', ['name' => $plan->name]) }}"
                                @class([
                                    'mt-8 inline-flex min-h-13 items-center justify-center rounded-full px-6 py-3 font-bold',
                                    'bg-brand-500 text-zinc-950 hover:bg-brand-400' => $highlight,
                                    'bg-badge-navy text-badge-cream hover:bg-zinc-950' => ! $highlight,
                                ])>{{ __('public.plans.choose') }}</a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </section>

    @if ($trainers->isNotEmpty())
        <section id="antrenori" class="{{ $section }}" aria-labelledby="trainers-title">
            <div class="{{ $container }}">
                <h2 id="trainers-title" class="{{ $sectionTitle }}">{{ __('public.trainers.title') }}</h2>
                <p class="{{ $sectionLead }}">{{ __('public.trainers.lead') }}</p>
                <ul class="mt-10 grid grid-cols-2 gap-4 lg:grid-cols-4">
                    @foreach ($trainers as $name => $classNames)
                        <li>
                            <div class="jf-display flex aspect-[3/4] items-center justify-center rounded-3xl bg-linear-to-br text-6xl font-black text-badge-cream {{ $tints[$loop->index % 4] }}" aria-hidden="true">{{ mb_substr($name, 0, 1) }}</div>
                            <h3 class="mt-3 font-semibold text-zinc-900 dark:text-white">{{ $name }}</h3>
                            <p class="mt-1 text-sm text-zinc-600 dark:text-white/65">{{ $classNames->implode(', ') }}</p>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    @if ($gallery->isNotEmpty())
        <section id="sala" class="{{ $section }}" aria-labelledby="gallery-title">
            <div class="{{ $container }}">
                <h2 id="gallery-title" class="{{ $sectionTitle }}">{{ __('public.gallery.title') }}</h2>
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

    <section id="contact" class="-mx-4 scroll-mt-20 bg-[linear-gradient(165deg,#16222e_40%,#3a1f18)] px-4 py-16 text-white sm:py-24" aria-labelledby="contact-title">
        <div class="{{ $container }} grid gap-10 lg:grid-cols-2 lg:gap-20">
            <div id="program" class="scroll-mt-20">
                <h2 id="contact-title" class="jf-display text-3xl font-extrabold tracking-tight sm:text-4xl">{{ __('public.cta.title') }}</h2>
                <p class="mt-3 text-white/75">{{ __('public.schedule.subtitle') }}</p>
                <dl class="mt-8">
                    @foreach ($schedule as $row)
                        <div class="flex flex-wrap items-baseline justify-between gap-x-4 border-b border-white/15 py-4">
                            <dt>
                                <span class="font-semibold">{{ $row['days'] }}</span>
                                @if ($loop->index === $todayRowIndex)
                                    <span class="ml-2 rounded-full bg-brand-500 px-2 py-0.5 text-xs font-bold text-zinc-950">{{ __('public.site.today_tag') }}</span>
                                @endif
                                <span class="block text-sm text-white/65">{{ $row['note'] }}@if ($classNote($loop->index) !== '') · {{ __('public.site.classes') }}: {{ $classNote($loop->index) }}@endif</span>
                            </dt>
                            <dd class="jf-display text-xl font-extrabold tabular-nums">{{ $row['hours'] }}</dd>
                        </div>
                    @endforeach
                </dl>
                <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:flex-wrap">
                    <a href="{{ $plansSectionHref }}" class="{{ $btnMain }}">{{ __('public.plans.cta_now') }}</a>
                    @if ($contact->phone)
                        <a href="{{ $contact->phoneUrl() }}" class="{{ $btnCream }}">{{ __('public.cta.call_us') }}</a>
                    @endif
                </div>
            </div>
            <div>
                <h3 class="text-lg font-semibold">{{ __('public.site.contact_title') }}</h3>
                @if ($contact->isEmpty())
                    <p class="mt-3 text-white/75">{{ __('public.site.visit') }}</p>
                @else
                    <dl class="mt-5 space-y-5">
                        @if ($contact->phone)
                            <div><dt class="text-sm font-bold text-brand-300">{{ __('public.site.phone') }}</dt>
                                <dd><a href="{{ $contact->phoneUrl() }}" class="inline-block py-1 text-lg font-semibold">{{ $contact->phone }}</a></dd></div>
                        @endif
                        @if ($contact->email)
                            <div><dt class="text-sm font-bold text-brand-300">{{ __('public.site.email') }}</dt>
                                <dd><a href="mailto:{{ $contact->email }}" class="inline-block break-all py-1 text-lg font-semibold">{{ $contact->email }}</a></dd></div>
                        @endif
                        @if ($contact->address)
                            <div><dt class="text-sm font-bold text-brand-300">{{ __('public.site.address') }}</dt>
                                <dd class="text-lg font-semibold">{{ $contact->address }}</dd>
                                <dd><a href="{{ $contact->mapUrl() }}" target="_blank" rel="noopener" class="inline-block py-1.5 font-semibold text-brand-300 underline underline-offset-4">{{ __('public.site.directions') }}</a></dd></div>
                        @endif
                    </dl>
                @endif
            </div>
        </div>
    </section>

    <nav id="home-dock" class="fixed inset-x-0 bottom-0 z-40 grid grid-cols-[1.4fr_1fr] gap-2 border-t border-white/10 bg-zinc-950/95 px-4 pt-2.5 pb-[calc(0.625rem+env(safe-area-inset-bottom))] lg:hidden" aria-label="{{ __('public.site.quick_actions') }}">
        <a href="{{ $plansSectionHref }}" class="{{ $btnMain }} min-h-12! py-2! text-sm">{{ __('public.plans.title') }}</a>
        @if ($contact->phone)
            <a href="{{ $contact->phoneUrl() }}" class="{{ $btnCream }} min-h-12! py-2! text-sm">{{ __('public.cta.call_us') }}</a>
        @else
            <a href="#contact" class="{{ $btnCream }} min-h-12! py-2! text-sm">{{ __('public.nav.contact') }}</a>
        @endif
    </nav>
</x-layouts.public>
