@php
    use App\Helpers\Helpers;
    use Illuminate\Support\Facades\Storage;

    $cartLines = collect($cart)
        ->map(fn ($quantity, $productId) => ['product' => $products->firstWhere('id', $productId), 'quantity' => $quantity, 'id' => $productId])
        ->filter(fn (array $line): bool => $line['product'] !== null)
        ->values();
    $cartTotal = $cartLines->sum(fn (array $line): float => (float) $line['product']->price * $line['quantity']);
@endphp

@extends('member.layouts.app')

@section('title', __('app.shop.member_shop_title'))

@section('content')
    <x-member.page-header :title="__('app.shop.member_shop_title')" :subtitle="__('app.shop.member_shop_subtitle')" />
    <x-member.shop-tabs />

    @if ($cartLines->isNotEmpty())
        <x-member.card class="mb-5 border-brand-500!" :title="__('app.shop.cart')">
            <ul class="divide-y divide-zinc-200 dark:divide-white/10">
                @foreach ($cartLines as $line)
                    <li class="flex items-center justify-between gap-3 py-2">
                        <div class="min-w-0">
                            <p class="truncate font-medium">{{ $line['product']->name }}</p>
                            <p class="text-sm text-zinc-600 tabular-nums dark:text-zinc-400">{{ $line['quantity'] }} × {{ Helpers::formatCurrency((float) $line['product']->price) }}</p>
                        </div>
                        <form method="POST" action="{{ route('member.shop.cart.remove', $line['id']) }}" data-jf-form>
                            @csrf
                            @method('DELETE')
                            <x-member.button variant="ghost" :aria-label="__('app.actions.remove').' '.$line['product']->name">
                                <x-member.icon name="close" />
                                <span class="hidden sm:inline">{{ __('app.actions.remove') }}</span>
                            </x-member.button>
                        </form>
                    </li>
                @endforeach
            </ul>
            <p class="flex justify-between gap-4 border-t border-zinc-200 py-3 text-lg font-bold dark:border-white/10">
                <span>{{ __('app.fields.total') }}</span>
                <span class="tabular-nums">{{ Helpers::formatCurrency((float) $cartTotal) }}</span>
            </p>
            <x-member.alert type="info" class="mb-3">
                <p>{{ __('app.member_ui.shop.pay_at_reception') }}</p>
            </x-member.alert>
            <form method="POST" action="{{ route('member.shop.checkout') }}" data-jf-form>
                @csrf
                <x-member.button size="lg" class="w-full"
                    onclick="return confirm({{ Js::from(__('app.member_ui.shop.confirm', ['total' => Helpers::formatCurrency((float) $cartTotal)])) }})">
                    {{ __('app.shop.checkout') }}
                </x-member.button>
            </form>
        </x-member.card>
    @endif

    @if ($products->isEmpty())
        <x-member.empty-state :title="__('app.shop.no_products')" icon="bag" />
    @else
        <ul class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($products as $product)
                @php
                    $stock = $product->availableStock();
                    $inStock = ! $product->track_stock || $stock > 0;
                    $max = $product->track_stock ? max(1, $stock) : 99;
                    $image = collect($product->images)->first();
                @endphp
                <li class="flex flex-col overflow-hidden rounded-2xl border border-zinc-200 bg-white dark:border-white/10 dark:bg-zinc-900">
                    @if (is_string($image) && $image !== '')
                        <img src="{{ Storage::disk('public')->url($image) }}" alt="" loading="lazy" class="aspect-video w-full object-cover">
                    @endif
                    <div class="flex flex-1 flex-col p-4">
                        <h2 class="font-semibold">{{ $product->name }}</h2>
                        @if ($product->description)
                            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">{{ $product->description }}</p>
                        @endif
                        <div class="mt-auto flex flex-wrap items-center justify-between gap-2 pt-3">
                            <p class="font-[Archivo] text-xl font-extrabold tabular-nums">{{ Helpers::formatCurrency((float) $product->price) }}</p>
                            @if (! $inStock)
                                <x-member.badge tone="red">{{ __('app.shop.out_of_stock') }}</x-member.badge>
                            @elseif ($product->track_stock)
                                <x-member.badge :tone="$stock < (int) config('shop.low_stock_threshold', 5) ? 'amber' : 'neutral'">{{ __('app.shop.stock_available', ['count' => $stock]) }}</x-member.badge>
                            @endif
                        </div>

                        @if ($inStock)
                            <form method="POST" action="{{ route('member.shop.cart.add') }}" data-jf-form class="mt-3 flex gap-2"
                                x-data="{ quantity: 1, max: {{ $max }} }">
                                @csrf
                                <input type="hidden" name="product_id" value="{{ $product->id }}">
                                <div class="flex items-center rounded-xl border border-zinc-300 dark:border-white/15">
                                    <button type="button" x-cloak @click="quantity = Math.max(1, quantity - 1)" :disabled="quantity <= 1"
                                        aria-label="{{ __('app.member_ui.shop.decrease') }}"
                                        class="flex h-11 w-11 items-center justify-center rounded-l-xl focus-visible:outline-2 focus-visible:outline-brand-600 disabled:opacity-40">
                                        <x-member.icon name="minus" class="h-4 w-4" />
                                    </button>
                                    <input type="number" name="quantity" value="1" min="1" max="{{ $max }}" inputmode="numeric" x-model.number="quantity"
                                        aria-label="{{ __('app.shop.quantity') }}: {{ $product->name }}"
                                        class="h-11 w-12 [appearance:textfield] bg-transparent text-center text-base font-semibold focus:outline-2 focus:outline-brand-600 [&::-webkit-inner-spin-button]:appearance-none">
                                    <button type="button" x-cloak @click="quantity = Math.min(max, (quantity || 0) + 1)" :disabled="quantity >= max"
                                        aria-label="{{ __('app.member_ui.shop.increase') }}"
                                        class="flex h-11 w-11 items-center justify-center rounded-r-xl focus-visible:outline-2 focus-visible:outline-brand-600 disabled:opacity-40">
                                        <x-member.icon name="plus" class="h-4 w-4" />
                                    </button>
                                </div>
                                <x-member.button class="flex-1">{{ __('app.shop.add_to_cart') }}</x-member.button>
                            </form>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
@endsection
