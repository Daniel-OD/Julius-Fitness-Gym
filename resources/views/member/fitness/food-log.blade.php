@php
    $macros = [
        ['label' => __('app.fitness.daily_calories'), 'value' => $totals['calories'], 'target' => $plan?->daily_calories, 'unit' => ''],
        ['label' => __('app.fitness.protein_g'), 'value' => $totals['protein'], 'target' => $plan?->protein_g, 'unit' => ' g'],
        ['label' => __('app.fitness.carbs_g'), 'value' => $totals['carbs'], 'target' => $plan?->carbs_g, 'unit' => ' g'],
        ['label' => __('app.fitness.fat_g'), 'value' => $totals['fat'], 'target' => $plan?->fat_g, 'unit' => ' g'],
    ];
@endphp

@extends('member.layouts.app')

@section('title', __('app.fitness.food_log'))
@section('inline_errors', '1')

@section('content')
    <x-member.page-header :title="__('app.fitness.food_log')" />
    <x-member.fitness-tabs />

    <div class="mb-4 flex items-center justify-between gap-2">
        <x-member.button :href="route('member.fitness.food-log', ['date' => $date->copy()->subDay()->toDateString()])" variant="secondary" :aria-label="__('app.member_ui.fitness.previous_day')">
            <x-member.icon name="chevron-left" />
        </x-member.button>
        <p class="text-center text-sm font-semibold">{{ $date->translatedFormat('l, d M Y') }}</p>
        <x-member.button :href="route('member.fitness.food-log', ['date' => $date->copy()->addDay()->toDateString()])" variant="secondary" :aria-label="__('app.member_ui.fitness.next_day')">
            <x-member.icon name="chevron-right" />
        </x-member.button>
    </div>

    <dl class="mb-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
        @foreach ($macros as $macro)
            <div class="rounded-2xl border border-zinc-200 bg-white p-4 dark:border-white/10 dark:bg-zinc-900">
                <dt class="text-xs text-zinc-600 dark:text-zinc-400">{{ $macro['label'] }}</dt>
                <dd class="mt-1">
                    <span class="font-[Archivo] text-2xl font-extrabold tabular-nums">{{ $macro['value'] }}{{ $macro['unit'] }}</span>
                    @if ($macro['target'])
                        <span class="text-sm text-zinc-600 dark:text-zinc-400">/ {{ $macro['target'] }}{{ $macro['unit'] }}</span>
                        <span class="mt-2 block h-1.5 overflow-hidden rounded-full bg-zinc-200 dark:bg-white/10" aria-hidden="true">
                            <span class="block h-full rounded-full bg-brand-500" style="width: {{ min(100, (int) round($macro['value'] / $macro['target'] * 100)) }}%"></span>
                        </span>
                    @endif
                </dd>
            </div>
        @endforeach
    </dl>

    <div class="grid items-start gap-4 lg:grid-cols-2 lg:gap-6">
        <x-member.card :title="__('app.fitness.add_food_log')">
            @if ($foods->isEmpty())
                <p class="text-sm text-zinc-600 dark:text-zinc-400">{{ __('app.member_ui.fitness.no_foods') }}</p>
            @else
                <form method="POST" action="{{ route('member.fitness.food-log.store') }}" class="grid grid-cols-2 gap-4 [&>*]:min-w-0" data-jf-form>
                    @csrf
                    <x-member.field name="logged_at" type="date" :label="__('app.fields.date')" :value="$date->toDateString()" required />
                    <x-member.field name="meal_type" as="select" :label="__('app.member_ui.fitness.meal')" required>
                        @foreach (\App\Enums\MealType::cases() as $mealType)
                            <option value="{{ $mealType->value }}" @selected(old('meal_type') === $mealType->value)>{{ $mealType->getLabel() }}</option>
                        @endforeach
                    </x-member.field>
                    <x-member.field name="food_item_id" as="select" :label="__('app.fitness.food_item')" class="col-span-2" required>
                        @foreach ($foods as $food)
                            <option value="{{ $food->id }}" @selected((int) old('food_item_id') === $food->id)>{{ $food->name }}</option>
                        @endforeach
                    </x-member.field>
                    <x-member.field name="quantity" type="number" min="0.1" step="0.1" inputmode="decimal" :label="__('app.shop.quantity')" :value="old('quantity', 100)" required />
                    <x-member.field name="unit" as="select" :label="__('app.shop.unit')">
                        <option value="g">g</option>
                        <option value="serving" @selected(old('unit') === 'serving')>{{ __('app.fitness.serving') }}</option>
                    </x-member.field>
                    <x-member.button size="lg" class="col-span-2">{{ __('app.fitness.add_food_log') }}</x-member.button>
                </form>
            @endif
        </x-member.card>

        @if ($logs->isEmpty())
            <x-member.empty-state :title="__('app.fitness.no_food_logs')" />
        @else
            <x-member.card :title="__('app.member_ui.fitness.logged')">
                <ul class="divide-y divide-zinc-200 text-sm dark:divide-white/10">
                    @foreach ($logs as $log)
                        <li class="flex items-center justify-between gap-4 py-3">
                            <div class="min-w-0">
                                <p class="font-medium">{{ $log->foodItem?->name }}</p>
                                <p class="text-zinc-600 dark:text-zinc-400">{{ $log->meal_type?->getLabel() }}</p>
                            </div>
                            <p class="shrink-0 tabular-nums">{{ (float) $log->quantity }} {{ $log->unit === 'serving' ? __('app.fitness.serving') : $log->unit }}</p>
                        </li>
                    @endforeach
                </ul>
            </x-member.card>
        @endif
    </div>
@endsection
