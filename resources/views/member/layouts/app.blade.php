@php
    use App\Helpers\Helpers;

    $gymName = data_get(Helpers::getSettings(), 'general.gym_name') ?: config('app.name');
    $member = auth('member')->user();
    $cartCount = array_sum(session('member_shop_cart', []));
    // Section strings arrive escaped; decode so the head component does not escape them twice.
    $pageTitle = collect([htmlspecialchars_decode($__env->yieldContent('title'), ENT_QUOTES), $gymName])->filter()->implode(' · ');

    $navItems = [
        ['route' => 'member.dashboard', 'active' => 'member.dashboard', 'icon' => 'home', 'label' => __('app.member_ui.nav.home')],
        ['module' => 'classes', 'route' => 'member.classes.index', 'active' => 'member.classes.*', 'icon' => 'calendar', 'label' => __('app.member_ui.nav.classes')],
        ['route' => 'member.qr.show', 'active' => 'member.qr.*', 'icon' => 'qr', 'label' => __('app.member_ui.nav.qr')],
        ['module' => 'shop', 'route' => 'member.shop.index', 'active' => 'member.shop.*', 'icon' => 'bag', 'label' => __('app.shop.member_shop_title')],
        ['module' => 'fitness', 'route' => 'member.fitness.workout-plan', 'active' => 'member.fitness.*', 'icon' => 'dumbbell', 'label' => __('app.member_ui.nav.fitness')],
    ];

    $menuItems = [
        ['href' => route('member.dashboard').'#invoices', 'icon' => 'receipt', 'label' => __('app.resources.invoices.plural')],
        ['module' => 'shop', 'href' => route('member.shop.orders'), 'icon' => 'bag', 'label' => __('app.member_ui.shop.my_orders')],
        ['href' => route('member.plans'), 'icon' => 'ticket', 'label' => __('app.member_ui.nav.plans')],
        ['href' => route('member.password.edit'), 'icon' => 'lock', 'label' => __('app.member_portal.change_password_link')],
    ];

    $isOn = fn (array $item): bool => ! isset($item['module']) || \App\Support\Modules::enabled($item['module']);
    $navItems = array_values(array_filter($navItems, $isOn));
    $menuItems = array_values(array_filter($menuItems, $isOn));
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full motion-safe:scroll-smooth">

<head>
    <x-layouts.partials.head-meta :title="$pageTitle" follow-device-theme />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @yield('head')
</head>

<body class="jf-min-h-screen bg-zinc-100 font-sans text-zinc-900 antialiased dark:bg-black dark:text-white">
    <a href="#main"
        class="sr-only z-50 rounded-lg bg-brand-500 px-4 py-3 text-sm font-semibold text-zinc-950 focus:not-sr-only focus:fixed focus:left-3 focus:top-3">
        {{ __('app.member_ui.nav.skip') }}
    </a>

    <header class="jf-safe-t sticky top-0 z-30 border-b border-zinc-200 bg-white/95 backdrop-blur dark:border-white/10 dark:bg-zinc-950/95 print:hidden">
        <div class="jf-safe-x mx-auto flex max-w-5xl items-center justify-between gap-3 px-4 py-2.5">
            <x-member.brand :href="route('member.dashboard')" />

            <nav aria-label="{{ __('app.member_ui.nav.main') }}" class="hidden items-center gap-1 md:flex">
                @foreach ($navItems as $item)
                    @php $isActive = request()->routeIs($item['active']); @endphp
                    <a href="{{ route($item['route']) }}" @if ($isActive) aria-current="page" @endif
                        @class([
                            'flex min-h-11 items-center gap-2 rounded-xl px-3 text-sm font-semibold focus-visible:outline-2 focus-visible:outline-brand-600',
                            'bg-zinc-900 text-white dark:bg-white dark:text-zinc-950' => $isActive,
                            'text-zinc-700 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-white/10' => ! $isActive,
                        ])>
                        <x-member.icon :name="$item['icon']" class="hidden h-4 w-4 lg:block" />
                        {{ $item['label'] }}
                        @if ($item['icon'] === 'bag' && $cartCount > 0)
                            <span class="flex h-5 min-w-5 items-center justify-center rounded-full bg-brand-500 px-1 text-xs font-bold text-zinc-950">{{ $cartCount }}</span>
                        @endif
                    </a>
                @endforeach
            </nav>

            <details class="relative shrink-0" x-data @click.outside="$el.open = false"
                @keydown.escape="$el.open = false; $el.querySelector('summary').focus()">
                <summary
                    class="flex min-h-11 min-w-11 cursor-pointer list-none items-center justify-center gap-1.5 rounded-xl border border-zinc-300 px-3 text-sm font-semibold focus-visible:outline-2 focus-visible:outline-brand-600 dark:border-white/15 [&::-webkit-details-marker]:hidden">
                    <x-member.icon name="user" />
                    <span class="sr-only lg:not-sr-only">{{ __('app.member_ui.nav.account') }}</span>
                    <x-member.icon name="chevron-down" class="hidden h-4 w-4 lg:block" />
                </summary>
                <div class="absolute right-0 mt-2 w-72 max-w-[calc(100vw-2rem)] rounded-2xl border border-zinc-200 bg-white p-2 shadow-xl dark:border-white/15 dark:bg-zinc-900">
                    <div class="border-b border-zinc-200 px-3 py-2 dark:border-white/10">
                        <p class="truncate text-sm font-semibold">{{ $member?->name }}</p>
                        <p class="truncate text-xs text-zinc-600 dark:text-zinc-400">{{ $member?->email }}</p>
                    </div>
                    <ul class="py-1">
                        @foreach ($menuItems as $item)
                            <li>
                                <a href="{{ $item['href'] }}" @click="$root.open = false"
                                    class="flex min-h-11 items-center gap-3 rounded-lg px-3 text-sm font-medium hover:bg-zinc-100 focus-visible:outline-2 focus-visible:outline-brand-600 dark:hover:bg-white/10">
                                    <x-member.icon :name="$item['icon']" />
                                    {{ $item['label'] }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                    <x-member.preferences class="justify-between border-t border-zinc-200 px-1 py-2 dark:border-white/10" />
                    <form method="POST" action="{{ route('member.logout') }}" class="border-t border-zinc-200 pt-2 dark:border-white/10">
                        @csrf
                        <x-member.button variant="ghost" class="w-full justify-start!">
                            <x-member.icon name="logout" />
                            {{ __('app.actions.logout') }}
                        </x-member.button>
                    </form>
                </div>
            </details>
        </div>
    </header>

    <main id="main" tabindex="-1" class="jf-safe-x mx-auto max-w-5xl px-4 pb-32 pt-5 focus:outline-none md:pb-12 md:pt-8">
        @if (session('success') || session('status'))
            <x-member.alert type="success" class="mb-4">{{ session('success') ?? session('status') }}</x-member.alert>
        @endif
        @if (session('error'))
            <x-member.alert type="error" class="mb-4">{{ session('error') }}</x-member.alert>
        @endif
        {{-- Pages whose fields show their own errors set this section to skip the summary. --}}
        @if ($errors->any() && ! $__env->hasSection('inline_errors'))
            <x-member.alert type="error" class="mb-4">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </x-member.alert>
        @endif

        @yield('content')
    </main>

    <nav aria-label="{{ __('app.member_ui.nav.main') }}"
        class="fixed inset-x-0 bottom-0 z-30 border-t border-zinc-200 bg-white pb-[env(safe-area-inset-bottom)] dark:border-white/10 dark:bg-zinc-950 md:hidden print:hidden">
        <ul class="mx-auto grid max-w-lg grid-cols-5">
            @foreach ($navItems as $item)
                @php
                    $isActive = request()->routeIs($item['active']);
                    $isQr = $item['icon'] === 'qr';
                @endphp
                <li>
                    <a href="{{ route($item['route']) }}" @if ($isActive) aria-current="page" @endif
                        @class([
                            'relative flex min-h-16 flex-col items-center justify-center gap-1 px-0.5 text-[0.6875rem] font-semibold focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-brand-600',
                            'text-brand-800 dark:text-brand-300' => $isActive && ! $isQr,
                            'text-zinc-600 dark:text-zinc-400' => ! $isActive && ! $isQr,
                            'text-zinc-950 dark:text-white' => $isQr,
                        ])>
                        @if ($isActive && ! $isQr)
                            <span class="absolute inset-x-4 top-0 h-0.5 rounded-full bg-brand-500" aria-hidden="true"></span>
                        @endif
                        @if ($isQr)
                            <span class="-mt-6 flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-500 text-zinc-950 ring-4 ring-white dark:ring-zinc-950">
                                <x-member.icon name="qr" class="h-7 w-7" />
                            </span>
                        @else
                            <span class="relative">
                                <x-member.icon :name="$item['icon']" class="h-6 w-6" />
                                @if ($item['icon'] === 'bag' && $cartCount > 0)
                                    <span class="absolute -right-2.5 -top-1.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-brand-500 px-1 text-[0.625rem] font-bold text-zinc-950">{{ $cartCount }}</span>
                                @endif
                            </span>
                        @endif
                        <span class="max-w-full truncate">{{ $item['label'] }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>
</body>

</html>
