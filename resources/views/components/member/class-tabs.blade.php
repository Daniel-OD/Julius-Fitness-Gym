<x-member.tabs :label="__('app.navigation.groups.classes')" :items="[
    ['href' => route('member.classes.index'), 'label' => __('app.classes.titles.weekly_schedule'), 'active' => request()->routeIs('member.classes.index')],
    ['href' => route('member.classes.my-bookings'), 'label' => __('app.classes.titles.my_bookings'), 'active' => request()->routeIs('member.classes.my-bookings')],
]" />
