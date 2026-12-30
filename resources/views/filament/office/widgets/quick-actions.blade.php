<x-filament-widgets::widget>
    @if (\App\Filament\Office\Actions\DeskActions::allowed())
        <div class="mb-3 grid grid-cols-1 gap-3 sm:grid-cols-3">
            {{ $this->newMemberAction }}
            {{ $this->sellSubscriptionAction }}
            {{ $this->takePaymentAction }}
        </div>
        <x-filament::button tag="a" size="xl" color="success" icon="heroicon-o-shopping-bag" class="mb-3 w-full"
            :href="\App\Filament\Office\Pages\SellProducts::getUrl(panel: 'office')">
            {{ __('app.products.sell') }}
        </x-filament::button>
        <x-filament::button tag="a" size="xl" color="gray" icon="heroicon-o-calculator" class="mb-3 w-full"
            :href="\App\Filament\Office\Pages\CloseDay::getUrl(panel: 'office')">
            {{ __('app.closing.title') }}
        </x-filament::button>
    @endif

    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
        <x-filament::button tag="a" size="xl" icon="heroicon-o-qr-code" :href="route('reception.scan')">
            {{ __('app.reception.open_scanner') }}
        </x-filament::button>
        <x-filament::button tag="a" size="xl" color="gray" icon="heroicon-o-check-circle"
            :href="\App\Filament\Resources\CheckIns\CheckInResource::getUrl('index', ['tableAction' => 'manualCheckIn'], panel: 'office')">
            {{ __('app.checkins.manual_checkin') }}
        </x-filament::button>
    </div>

    <x-filament-actions::modals />
</x-filament-widgets::widget>
