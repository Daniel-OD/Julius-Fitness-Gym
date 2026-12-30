<?php

namespace App\Filament\Resources\DayClosings\Pages;

use App\Filament\Resources\DayClosings\DayClosingResource;
use App\Services\Closing\AccountantExport;
use App\Support\AppConfig;
use App\Support\Data;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Resources\Pages\ListRecords;

class ListDayClosings extends ListRecords
{
    protected static string $resource = DayClosingResource::class;

    #[\Override]
    protected function getHeaderActions(): array
    {
        $month = fn (): CarbonImmutable => CarbonImmutable::today(AppConfig::timezone())->startOfMonth();

        return [
            Action::make('export')
                ->label(__('app.closing.export'))
                ->icon('heroicon-o-arrow-down-tray')
                ->modalWidth('md')
                ->modalSubmitActionLabel(__('app.closing.download'))
                ->schema([
                    DatePicker::make('from')
                        ->label(__('app.closing.from'))
                        ->default(fn (): string => $month()->toDateString())
                        ->required(),
                    DatePicker::make('to')
                        ->label(__('app.closing.to'))
                        ->default(fn (): string => CarbonImmutable::today(AppConfig::timezone())->toDateString())
                        ->afterOrEqual('from')
                        ->required(),
                ])
                ->authorize(fn (): bool => auth()->user()?->isAdministrator() ?? false)
                ->action(fn (array $data) => app(AccountantExport::class)->download(
                    CarbonImmutable::parse(Data::string($data['from']))->toDateString(),
                    CarbonImmutable::parse(Data::string($data['to']))->toDateString(),
                )),
        ];
    }
}
