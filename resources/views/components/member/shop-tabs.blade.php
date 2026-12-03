<x-member.tabs :label="__('app.shop.member_shop_title')" :items="[
    ['href' => route('member.shop.index'), 'label' => __('app.member_ui.shop.tab_products'), 'active' => request()->routeIs('member.shop.index')],
    ['href' => route('member.shop.orders'), 'label' => __('app.shop.purchase_history'), 'active' => request()->routeIs('member.shop.orders')],
]" />
