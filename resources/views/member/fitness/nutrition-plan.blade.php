@extends('member.layouts.app')

@section('title', __('app.fitness.my_nutrition_plan'))

@section('content')
    <x-member.page-header :title="__('app.fitness.my_nutrition_plan')" :subtitle="$plan?->name" />
    <x-member.fitness-tabs />

    @if (! $plan)
        <x-member.empty-state :title="__('app.fitness.no_nutrition_plan')" icon="dumbbell">
            <p class="text-sm text-zinc-600 dark:text-zinc-400">{{ __('app.member_ui.fitness.ask_staff') }}</p>
        </x-member.empty-state>
    @else
        <dl class="mb-5 grid grid-cols-2 gap-3 sm:grid-cols-4">
            @foreach ([
                [__('app.fitness.daily_calories'), $plan->daily_calories],
                [__('app.fitness.protein_g'), $plan->protein_g.' g'],
                [__('app.fitness.carbs_g'), $plan->carbs_g.' g'],
                [__('app.fitness.fat_g'), $plan->fat_g.' g'],
            ] as [$label, $value])
                <div class="rounded-2xl border border-zinc-200 bg-white p-4 dark:border-white/10 dark:bg-zinc-900">
                    <dt class="text-xs text-zinc-600 dark:text-zinc-400">{{ $label }}</dt>
                    <dd class="mt-1 font-[Archivo] text-2xl font-extrabold tabular-nums">{{ $value }}</dd>
                </div>
            @endforeach
        </dl>

        <div class="grid items-start gap-3 md:grid-cols-2">
            @foreach ($plan->meals as $meal)
                <x-member.card :title="collect([$meal->meal_type?->getLabel(), $meal->name])->filter()->unique()->implode(': ')">
                    <ul class="divide-y divide-zinc-200 text-sm dark:divide-white/10">
                        @foreach ($meal->items as $item)
                            <li class="flex justify-between gap-4 py-2">
                                <span>{{ $item->foodItem?->name }}</span>
                                <span class="shrink-0 tabular-nums text-zinc-600 dark:text-zinc-400">{{ (float) $item->quantity }} {{ $item->unit }}</span>
                            </li>
                        @endforeach
                    </ul>
                </x-member.card>
            @endforeach
        </div>

        <x-member.button :href="route('member.fitness.food-log')" class="mt-5 w-full sm:w-auto">{{ __('app.fitness.add_food_log') }}</x-member.button>
    @endif
@endsection
