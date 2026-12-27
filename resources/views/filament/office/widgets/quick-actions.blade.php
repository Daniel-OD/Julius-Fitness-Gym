<x-filament-widgets::widget>
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
        <x-filament::button tag="a" size="xl" icon="heroicon-o-qr-code" :href="route('reception.scan')">
            {{ __('app.reception.open_scanner') }}
        </x-filament::button>
        <x-filament::button tag="a" size="xl" color="gray" icon="heroicon-o-check-circle"
            :href="\App\Filament\Resources\CheckIns\CheckInResource::getUrl('index', ['tableAction' => 'manualCheckIn'], panel: 'office')">
            {{ __('app.checkins.manual_checkin') }}
        </x-filament::button>
    </div>
</x-filament-widgets::widget>
