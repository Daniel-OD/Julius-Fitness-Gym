<?php

namespace App\Filament\Resources\ProductSales;

use App\Filament\Resources\ProductSales\Pages\ListProductSales;
use App\Helpers\Helpers;
use App\Models\ProductSale;
use App\Models\ProductSaleItem;
use App\Services\Products\ProductSaleService;
use App\Support\AppConfig;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;

class ProductSaleResource extends Resource
{
    protected static ?string $model = ProductSale::class;

    #[\Override]
    public static function getModelLabel(): string
    {
        return __('app.products.sale');
    }

    #[\Override]
    public static function getPluralModelLabel(): string
    {
        return __('app.products.sales');
    }

    #[\Override]
    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['items', 'seller']))
            ->columns([
                TextColumn::make('created_at')
                    ->label(__('app.fields.date'))
                    ->dateTime('d.m H:i', AppConfig::timezone())
                    ->sortable(),
                TextColumn::make('products')
                    ->label(__('app.products.plural'))
                    ->state(fn (ProductSale $record): array => $record->items
                        ->map(fn (ProductSaleItem $item): string => "{$item->quantity} × {$item->name}")
                        ->all())
                    ->listWithLineBreaks()
                    ->wrap(),
                TextColumn::make('total')
                    ->label(__('app.products.total'))
                    ->formatStateUsing(fn (mixed $state): string => Helpers::formatCurrency((float) $state))
                    ->color(fn (ProductSale $record): ?string => $record->cancelled_at ? 'danger' : null)
                    ->description(fn (ProductSale $record): ?string => $record->cancelled_at ? __('app.products.cancelled') : null)
                    ->summarize(Sum::make()
                        ->query(fn (QueryBuilder $query): QueryBuilder => $query->whereNull('cancelled_at'))
                        ->formatStateUsing(fn (mixed $state): string => Helpers::formatCurrency((float) $state))),
                TextColumn::make('payment_method')
                    ->label(__('app.desk.method'))
                    ->formatStateUsing(fn (string $state): string => __("app.desk.{$state}"))
                    ->badge(),
                TextColumn::make('seller.name')
                    ->label(__('app.products.seller'))
                    ->visibleFrom('md'),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                Filter::make('today')
                    ->label(__('app.products.today'))
                    ->query(fn (Builder $query): Builder => $query->whereIn('id', ProductSale::query()->today()->select('id')))
                    ->toggle(),
            ])
            ->recordActions([
                Action::make('cancelSale')
                    ->iconButton()
                    ->label(__('app.products.cancel_sale'))
                    ->icon('heroicon-o-arrow-uturn-left')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalDescription(__('app.products.cancel_help'))
                    ->visible(fn (ProductSale $record): bool => $record->cancelled_at === null)
                    ->authorize(fn (): bool => auth()->user()?->isAdministrator() ?? false)
                    ->action(fn (ProductSale $record) => app(ProductSaleService::class)->cancel($record)),
            ]);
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
            'index' => ListProductSales::route('/'),
        ];
    }
}
