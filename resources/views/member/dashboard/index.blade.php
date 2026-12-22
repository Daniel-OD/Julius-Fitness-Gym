@php
    use App\Enums\Status;
    use App\Helpers\Helpers;

    $isPaid = fn ($invoice): bool => $invoice->status === Status::Paid
        || (float) ($invoice->due_amount ?? 0) <= 0;
    $isVoid = fn ($invoice): bool => in_array($invoice->status, [Status::Cancelled, Status::Refund], true);

    $outstanding = $invoices->reject(fn ($invoice): bool => $isPaid($invoice) || $isVoid($invoice));

    $passTone = match ($subscriptionBadgeTone) {
        'green' => 'green',
        'orange' => 'amber',
        'red' => 'red',
        default => $pendingPaymentSubscription ? 'brand' : 'neutral',
    };

    $passStatus = match (true) {
        $activeSubscription !== null && $daysRemaining > 7 => __('app.status.active'),
        $activeSubscription !== null => __('app.status.expiring'),
        $pendingPaymentSubscription !== null => __('app.member.plans.pending_payment_title'),
        default => __('app.status.inactive'),
    };

    $showRenew = $activeSubscription === null || $daysRemaining <= 7;

    $shortcuts = [
        ['module' => 'classes', 'href' => route('member.classes.index'), 'icon' => 'calendar', 'label' => __('app.member_ui.dashboard.book_class')],
        ['module' => 'fitness', 'href' => route('member.fitness.workout-plan'), 'icon' => 'dumbbell', 'label' => __('app.fitness.my_workout_plan')],
        ['module' => 'shop', 'href' => route('member.shop.index'), 'icon' => 'bag', 'label' => __('app.shop.member_shop_title')],
        ['href' => route('member.password.edit'), 'icon' => 'lock', 'label' => __('app.member_portal.change_password_link')],
    ];

    $shortcuts = array_values(array_filter($shortcuts, fn (array $item): bool => ! isset($item['module']) || \App\Support\Modules::enabled($item['module'])));
@endphp

@extends('member.layouts.app')

@section('title', __('app.member_ui.nav.home'))

@section('content')
    <x-member.page-header :title="__('app.member_portal.welcome', ['name' => $member->name])" />

    @if ($pendingPaymentSubscription?->plan)
        <x-member.alert type="info" :title="__('app.member.plans.pending_payment_title')" class="mb-4">
            <p>{{ __('app.member.plans.pending_payment_plan', ['plan' => $pendingPaymentSubscription->plan->name]) }}</p>
            @if ($pendingPaymentSubscription->start_date->isFuture())
                <p>{{ __('app.member.plans.pending_payment_starts', ['date' => $pendingPaymentSubscription->start_date->translatedFormat('d M Y')]) }}</p>
            @endif
            <p>{{ __('app.member.plans.pay_at_reception') }}</p>
        </x-member.alert>
    @endif

    <div class="grid items-start gap-4 lg:grid-cols-5 lg:gap-6">
        <div class="space-y-4 lg:col-span-3 lg:space-y-6">
            <x-member.pass
                :qr-svg="$qrSvg"
                :qr-url="route('member.qr.show')"
                :code="$member->code"
                :plan-name="$activeSubscription?->plan?->name"
                :status="$passStatus"
                :tone="$passTone"
                :days="$activeSubscription ? $daysRemaining : null"
                :start-date="$activeSubscription?->start_date"
                :end-date="$activeSubscription?->end_date"
                :empty-text="$activeSubscription ? null : __('app.member_portal.no_active_subscription')">
                <x-member.button :href="route('member.qr.show')" size="lg" class="flex-1">
                    <x-member.icon name="qr" />
                    {{ __('app.member_portal.show_qr') }}
                </x-member.button>
                @if ($showRenew)
                    <x-member.button :href="route('member.plans')" variant="secondary" size="lg">
                        {{ $activeSubscription ? __('app.member_ui.dashboard.renew') : __('app.member_ui.dashboard.see_plans') }}
                    </x-member.button>
                @endif
            </x-member.pass>

            <nav aria-label="{{ __('app.member_ui.dashboard.shortcuts') }}" class="lg:hidden">
                @include('member.dashboard.shortcuts')
            </nav>

            <x-member.card id="invoices" class="scroll-mt-20" :title="__('app.resources.invoices.plural')">
                @if ($outstanding->isNotEmpty())
                    <x-member.alert type="warning" class="mb-3">
                        <p class="font-semibold">
                            {{ __('app.member_ui.dashboard.outstanding', [
                                'count' => $outstanding->count(),
                                'total' => Helpers::formatCurrency((float) $outstanding->sum('due_amount')),
                            ]) }}
                        </p>
                    </x-member.alert>
                @endif

                @if ($invoices->isEmpty())
                    <x-member.empty-state :title="__('app.member_portal.no_invoices')" icon="receipt" />
                @else
                    <ul class="divide-y divide-zinc-200 dark:divide-white/10">
                        @foreach ($invoices as $invoice)
                            @php
                                $paid = $isPaid($invoice);
                                [$tone, $label] = match (true) {
                                    $isVoid($invoice) => ['neutral', $invoice->status->getLabel()],
                                    $paid => ['green', __('app.fields.paid')],
                                    $invoice->status === Status::Overdue => ['red', $invoice->status->getLabel()],
                                    default => ['amber', __('app.member_portal.unpaid')],
                                };
                            @endphp
                            <li class="flex items-center justify-between gap-3 py-3">
                                <div class="min-w-0">
                                    <p class="flex flex-wrap items-center gap-2">
                                        <span class="font-semibold tabular-nums">{{ Helpers::formatCurrency((float) ($invoice->total_amount ?? 0)) }}</span>
                                        <x-member.badge :tone="$tone">{{ $label }}</x-member.badge>
                                    </p>
                                    <p class="mt-1 truncate text-xs text-zinc-600 dark:text-zinc-400">
                                        {{ $invoice->number ?? __('app.placeholders.dash') }} · {{ $invoice->date?->translatedFormat('d M Y') ?? __('app.placeholders.dash') }}
                                    </p>
                                </div>
                                <x-member.button :href="route('member.invoices.pdf', $invoice)" variant="secondary" class="shrink-0"
                                    :aria-label="__('app.member_portal.download_pdf').' '.$invoice->number">
                                    <x-member.icon name="download" />
                                    PDF
                                </x-member.button>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-member.card>
        </div>

        <div class="space-y-4 lg:col-span-2 lg:space-y-6">
            @module('classes')
            <x-member.card :title="__('app.member_ui.dashboard.next_class')">
                @if ($nextBooking)
                    <p class="font-[Archivo] text-lg font-extrabold">{{ $nextBooking->schedule->gymClass->name }}</p>
                    <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">
                        {{ $nextBooking->booked_date->translatedFormat('l, d M') }}, {{ substr($nextBooking->schedule->start_time, 0, 5) }}
                        @if ($nextBooking->schedule->location)
                            , {{ $nextBooking->schedule->location }}
                        @endif
                    </p>
                    <x-member.button :href="route('member.classes.my-bookings')" variant="secondary" class="mt-3 w-full">
                        {{ __('app.classes.titles.my_bookings') }}
                    </x-member.button>
                @else
                    <p class="text-sm text-zinc-600 dark:text-zinc-400">{{ __('app.classes.labels.no_upcoming_bookings') }}</p>
                    <x-member.button :href="route('member.classes.index')" variant="secondary" class="mt-3 w-full">
                        {{ __('app.classes.actions.browse_classes') }}
                    </x-member.button>
                @endif
            </x-member.card>
            @endmodule

            <nav aria-label="{{ __('app.member_ui.dashboard.shortcuts') }}" class="hidden lg:block">
                @include('member.dashboard.shortcuts')
            </nav>
        </div>
    </div>
@endsection
