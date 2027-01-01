<x-filament-widgets::widget>
    @php($sells = \App\Filament\Office\Actions\DeskActions::allowed())

    {{-- Big square targets for a tablet or phone at the desk, the most frequent first. --}}
    <div @class(['jf-desk-tiles', 'jf-desk-tiles--sales' => $sells])>
        <x-filament::button tag="a" size="xl" icon="heroicon-o-qr-code" class="jf-desk-tile"
            :href="route('reception.scan')">
            {{ __('app.reception.open_scanner') }}
        </x-filament::button>
        <x-filament::button tag="a" size="xl" color="gray" icon="heroicon-o-check-circle" class="jf-desk-tile"
            :href="\App\Filament\Resources\CheckIns\CheckInResource::getUrl('index', ['tableAction' => 'manualCheckIn'], panel: 'office')">
            {{ __('app.checkins.manual_checkin') }}
        </x-filament::button>
        @if ($sells)
            {{ $this->newMemberAction }}
            {{ $this->sellSubscriptionAction }}
            <x-filament::button tag="a" size="xl" color="gray" icon="heroicon-o-shopping-bag" class="jf-desk-tile jf-desk-tile--products"
                :href="\App\Filament\Office\Pages\SellProducts::getUrl(panel: 'office')">
                {{ __('app.products.sell') }}
            </x-filament::button>
            {{ $this->takePaymentAction }}
        @endif
    </div>

    @if ($sells)
        {{-- Once a day, so it stays out of the way of the tiles. --}}
        <div class="jf-desk-closing">
            <x-filament::button tag="a" size="lg" color="gray" icon="heroicon-o-calculator"
                :href="\App\Filament\Office\Pages\CloseDay::getUrl(panel: 'office')">
                {{ __('app.closing.title') }}
            </x-filament::button>
        </div>
    @endif

    <x-filament-actions::modals />
</x-filament-widgets::widget>
