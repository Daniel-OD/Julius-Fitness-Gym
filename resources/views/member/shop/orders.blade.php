@php
    use App\Enums\SaleStatus;
    use App\Helpers\Helpers;
@endphp

@extends('member.layouts.app')

@section('title', __('app.shop.purchase_history'))

@section('content')
    <x-member.page-header :title="__('app.shop.purchase_history')" :subtitle="__('app.shop.purchase_history_subtitle')" />
    <x-member.shop-tabs />

    @if ($sales->isEmpty())
        <x-member.empty-state :title="__('app.shop.no_orders')" icon="receipt">
            <x-member.button :href="route('member.shop.index')">{{ __('app.shop.back_to_shop') }}</x-member.button>
        </x-member.empty-state>
    @else
        <ul class="space-y-3">
            @foreach ($sales as $sale)
                <li>
                    <x-member.card>
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <h2 class="font-semibold">{{ __('app.member_ui.shop.order', ['number' => $sale->id]) }}</h2>
                                <p class="text-sm text-zinc-600 dark:text-zinc-400">{{ $sale->created_at?->translatedFormat('d M Y, H:i') }}</p>
                            </div>
                            @if ($sale->status)
                                <x-member.badge :tone="match ($sale->status) { SaleStatus::Completed => 'green', SaleStatus::Pending => 'amber', default => 'neutral' }">{{ $sale->status === SaleStatus::Pending ? __('app.member_ui.shop.awaiting_payment') : $sale->status->getLabel() }}</x-member.badge>
                            @endif
                        </div>
                        @if ($sale->status === SaleStatus::Pending)
                            <p class="mt-3 text-sm text-amber-900 dark:text-amber-200">{{ __('app.member_ui.shop.pending_help') }}</p>
                        @endif
                        <ul class="mt-3 divide-y divide-zinc-200 text-sm dark:divide-white/10">
                            @foreach ($sale->items as $item)
                                <li class="flex justify-between gap-4 py-2">
                                    <span>{{ $item->product?->name ?? __('app.placeholders.dash') }} × {{ $item->quantity }}</span>
                                    <span class="shrink-0 tabular-nums">{{ Helpers::formatCurrency((float) $item->subtotal) }}</span>
                                </li>
                            @endforeach
                        </ul>
                        <p class="flex justify-between gap-4 border-t border-zinc-200 pt-3 font-bold dark:border-white/10">
                            <span>{{ __('app.fields.total') }}</span>
                            <span class="tabular-nums">{{ Helpers::formatCurrency((float) $sale->total) }}</span>
                        </p>
                    </x-member.card>
                </li>
            @endforeach
        </ul>

        <div class="mt-6">{{ $sales->links() }}</div>
    @endif
@endsection
