<x-member.tabs :label="__('app.navigation.groups.fitness')" :items="[
    ['href' => route('member.fitness.workout-plan'), 'label' => __('app.member_ui.fitness.tab_workout'), 'active' => request()->routeIs('member.fitness.workout-plan')],
    ['href' => route('member.fitness.nutrition-plan'), 'label' => __('app.member_ui.fitness.tab_nutrition'), 'active' => request()->routeIs('member.fitness.nutrition-plan')],
    ['href' => route('member.fitness.food-log'), 'label' => __('app.fitness.food_log'), 'active' => request()->routeIs('member.fitness.food-log')],
]" />
