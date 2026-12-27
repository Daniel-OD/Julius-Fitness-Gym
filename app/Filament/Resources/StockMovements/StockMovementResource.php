<?php

namespace App\Filament\Resources\StockMovements;

use App\Enums\StockMovementType;
use App\Filament\Resources\StockMovements\Pages\ListStockMovements;
use App\Models\StockMovement;
use App\Support\AppConfig;
use Carbon\CarbonImmutable;
use Filament\Forms\Components\DatePicker;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Read-only history of everything that changed the stock, for checks and audits.
 */
class StockMovementResource extends Resource
{
    protected static ?string $model = StockMovement::class;

    #[\Override]
    public static function getModelLabel(): string
    {
        return __('app.products.movement_singular');
    }

    #[\Override]
    public static function getPluralModelLabel(): string
    {
        return __('app.products.movements');
    }

    #[\Override]
    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['product', 'author']))
            ->columns([
                TextColumn::make('created_at')
                    ->label(__('app.fields.date'))
                    ->dateTime('d.m.Y H:i', AppConfig::timezone())
                    ->sortable(),
                TextColumn::make('product.name')
                    ->label(__('app.products.singular'))
                    ->description(fn (StockMovement $record): ?string => $record->note)
                    ->searchable()
                    ->wrap(),
                TextColumn::make('quantity')
                    ->label(__('app.products.quantity'))
                    ->formatStateUsing(fn (int $state): string => sprintf('%+d', $state)),
                TextColumn::make('type')
                    ->label(__('app.products.type'))
                    ->badge(),
                TextColumn::make('stock_after')
                    ->label(__('app.products.stock_after'))
                    ->placeholder('—'),
                TextColumn::make('author.name')
                    ->label(__('app.products.who')),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('type')
                    ->label(__('app.products.type'))
                    ->options(StockMovementType::class)
                    ->multiple(),
                Filter::make('period')
                    ->schema([
                        DatePicker::make('from')->label(__('app.products.from')),
                        DatePicker::make('until')->label(__('app.products.until')),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['from'] ?? null, fn (Builder $query, string $date): Builder => $query->where('created_at', '>=', self::inAppTime($date)->startOfDay()->setTimezone(config('app.timezone'))))
                        ->when($data['until'] ?? null, fn (Builder $query, string $date): Builder => $query->where('created_at', '<=', self::inAppTime($date)->endOfDay()->setTimezone(config('app.timezone'))))),
            ]);
    }

    private static function inAppTime(string $date): CarbonImmutable
    {
        return CarbonImmutable::parse(substr($date, 0, 10), AppConfig::timezone());
    }

    #[\Override]
    public static function canCreate(): bool
    {
        return false;
    }

    #[\Override]
    public static function getPages(): array
    {
        return [
            'index' => ListStockMovements::route('/'),
        ];
    }
}
