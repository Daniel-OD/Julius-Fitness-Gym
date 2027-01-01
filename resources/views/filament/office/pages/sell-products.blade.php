<x-filament-panels::page>
    @php
        $lines = $this->lines();
        $products = $this->products();
        $total = array_sum(array_column($lines, 'amount'));
    @endphp

    <div class="mx-auto flex w-full max-w-3xl flex-col gap-4">
        <x-filament::button size="xl" icon="heroicon-o-camera" class="w-full"
            x-on:click="window.scanBarcode().then(code => code && $wire.scan(code))">
            {{ __('app.products.scan') }}
        </x-filament::button>

        <form wire:submit="scan">
            <x-filament::input.wrapper prefix-icon="heroicon-o-qr-code">
                <x-filament::input type="text" wire:model="code" inputmode="numeric" autocomplete="off"
                    :placeholder="__('app.products.code_placeholder')" :aria-label="__('app.products.barcode')" />
            </x-filament::input.wrapper>
        </form>

        @if ($lines !== [])
            <x-filament::section>
                <ul class="divide-y divide-gray-200 dark:divide-white/10">
                    @foreach ($lines as $line)
                        <li wire:key="line-{{ $line['product']->id }}" class="flex items-center gap-3 py-2">
                            <span class="min-w-0 flex-1">
                                <span class="block font-medium">{{ $line['product']->name }}</span>
                                <span class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Helpers\Helpers::formatCurrency($line['amount']) }}</span>
                            </span>
                            <x-filament::icon-button icon="heroicon-o-minus-circle" size="xl" color="gray"
                                :label="__('app.products.one_less')" wire:click="remove({{ $line['product']->id }})" />
                            <span class="w-6 text-center text-lg font-semibold tabular-nums">{{ $line['quantity'] }}</span>
                            <x-filament::icon-button icon="heroicon-o-plus-circle" size="xl" color="gray"
                                :label="__('app.products.one_more')" wire:click="add({{ $line['product']->id }})" />
                        </li>
                    @endforeach
                </ul>

                <p class="mt-3 flex justify-between text-2xl font-semibold">
                    <span>{{ __('app.products.total') }}</span>
                    <span class="tabular-nums">{{ \App\Helpers\Helpers::formatCurrency($paymentMethod === 'free' ? 0 : $total) }}</span>
                </p>

                <div class="mt-3 grid grid-cols-3 gap-2" role="radiogroup" aria-label="{{ __('app.desk.method') }}">
                    @foreach (['cash', 'card', 'free'] as $method)
                        <x-filament::button role="radio" size="lg" wire:click="$set('paymentMethod', '{{ $method }}')"
                            :aria-checked="$paymentMethod === $method ? 'true' : 'false'"
                            :color="$paymentMethod === $method ? 'primary' : 'gray'">
                            {{ $method === 'free' ? __('app.products.free') : __('app.desk.'.$method) }}
                        </x-filament::button>
                    @endforeach
                </div>

                @if ($paymentMethod === 'card')
                    <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">{{ __('app.desk.card_hint') }}</p>
                @endif

                @if ($paymentMethod === 'free')
                    <div class="mt-3 grid grid-cols-1 gap-2 sm:grid-cols-3" role="radiogroup" aria-label="{{ __('app.products.reason') }}">
                        @foreach (\App\Enums\StockMovementType::unpaid() as $option)
                            <x-filament::button role="radio" wire:click="$set('reason', '{{ $option->value }}')"
                                :aria-checked="$reason === $option->value ? 'true' : 'false'"
                                :color="$reason === $option->value ? 'primary' : 'gray'">
                                {{ $option->getLabel() }}
                            </x-filament::button>
                        @endforeach
                    </div>
                    <x-filament::input.wrapper class="mt-2">
                        <x-filament::input type="text" wire:model="note" maxlength="255"
                            :placeholder="__('app.products.note_placeholder')" :aria-label="__('app.products.note')" />
                    </x-filament::input.wrapper>
                @endif

                <x-filament::button size="xl" color="success" icon="heroicon-o-check" class="mt-3 w-full"
                    wire:click="sell" wire:loading.attr="disabled">
                    {{ $paymentMethod === 'free' ? __('app.products.take_out') : __('app.products.confirm') }}
                </x-filament::button>
            </x-filament::section>
        @endif

        @if ($products->count() > 8 || $search !== '')
            <x-filament::input.wrapper prefix-icon="heroicon-o-magnifying-glass">
                <x-filament::input type="search" wire:model.live.debounce.300ms="search"
                    :placeholder="__('app.products.search')" :aria-label="__('app.products.search')" />
            </x-filament::input.wrapper>
        @endif

        @if ($products->isEmpty())
            <p class="text-center text-gray-500 dark:text-gray-400">
                {{ $search !== '' ? __('app.products.not_found') : __('app.products.none') }}
            </p>
            @if ($search === '' && auth()->user()?->isAdministrator())
                <x-filament::button tag="a" size="xl" color="gray" icon="heroicon-m-plus" class="w-full"
                    :href="\App\Filament\Resources\Products\ProductResource::getUrl(panel: 'admin')">
                    {{ __('app.products.new') }}
                </x-filament::button>
            @endif
        @else
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                @foreach ($products as $product)
                    <button type="button" wire:key="product-{{ $product->id }}" wire:click="add({{ $product->id }})"
                        class="flex min-h-24 flex-col items-center justify-center gap-1 rounded-xl bg-white p-3 text-center shadow-sm ring-1 ring-gray-950/10 active:scale-95 dark:bg-white/5 dark:ring-white/10">
                        <span class="font-semibold leading-tight">{{ $product->name }}</span>
                        <span class="text-primary-700 dark:text-primary-400">{{ \App\Helpers\Helpers::formatCurrency((float) $product->price) }}</span>
                        @if ($product->isRunningOut())
                            <span class="text-xs text-danger-600 dark:text-danger-400">{{ __('app.products.stock') }}: {{ $product->stock }}</span>
                        @endif
                    </button>
                @endforeach
            </div>
        @endif
    </div>
</x-filament-panels::page>
