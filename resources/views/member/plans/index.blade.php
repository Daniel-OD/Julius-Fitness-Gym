@php
    use App\Helpers\Helpers;
@endphp

@extends('member.layouts.app')

@section('title', __('app.member.plans.title'))

@section('content')
    <x-member.page-header :title="__('app.member.plans.title')" :subtitle="__('app.member.plans.subtitle')" />

    @if ($currentSubscription?->plan)
        <x-member.alert type="warning" class="mb-4">
            <p>{{ __('app.member_ui.plans.active_notice', ['plan' => $currentSubscription->plan->name, 'date' => $currentSubscription->end_date->translatedFormat('d M Y')]) }}</p>
        </x-member.alert>
    @endif

    @if ($plans->isEmpty())
        <x-member.empty-state :title="__('app.member.plans.no_plans')" />
    @else
        <ul class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($plans as $plan)
                @php
                    $price = Helpers::formatCurrency((float) $plan->amount);
                    $isPending = $pendingPlanIds->contains($plan->id);
                @endphp
                <li class="flex flex-col rounded-2xl border border-zinc-200 bg-white p-5 dark:border-white/10 dark:bg-zinc-900">
                    <div class="flex items-start justify-between gap-3">
                        <h2 class="text-lg font-semibold">{{ $plan->name }}</h2>
                        @if ($isPending)
                            <x-member.badge tone="brand">{{ __('app.member.plans.pending_payment_title') }}</x-member.badge>
                        @endif
                    </div>
                    <p class="mt-3 font-[Archivo] text-3xl font-black tabular-nums">{{ $price }}</p>
                    <p class="text-sm text-zinc-600 dark:text-zinc-400">{{ $plan->days }} {{ __('app.member.plans.days') }}</p>

                    @if (filled($plan->description))
                        <p class="mt-3 text-sm leading-relaxed text-zinc-700 dark:text-zinc-300">{{ $plan->description }}</p>
                    @endif

                    <div class="mt-auto pt-5">
                        @if ($isPending)
                            <x-member.button :href="route('member.dashboard').'#invoices'" variant="secondary" class="w-full">
                                {{ __('app.member_ui.plans.view_invoice') }}
                            </x-member.button>
                        @else
                            <form method="POST" action="{{ route('member.plans.select', $plan) }}" data-jf-form>
                                @csrf
                                <x-member.button class="w-full"
                                    onclick="return confirm({{ Js::from(__('app.member_ui.plans.confirm', ['plan' => $plan->name, 'price' => $price])) }})">
                                    {{ __('app.member.plans.choose_plan') }}
                                </x-member.button>
                            </form>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
@endsection
