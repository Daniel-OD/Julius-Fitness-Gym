<?php

namespace App\Filament\Resources\Products\Pages;

use App\Enums\StockMovementType;
use App\Filament\Resources\Products\ProductResource;
use App\Models\Product;
use App\Support\Filament\BarcodeScanAction;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\Utilities\Set;

class ManageProducts extends ManageRecords
{
    protected static string $resource = ProductResource::class;

    #[\Override]
    protected function getHeaderActions(): array
    {
        return [
            Action::make('receiveStock')
                ->label(__('app.products.receive'))
                ->icon('heroicon-o-inbox-arrow-down')
                ->color('gray')
                ->modalWidth('sm')
                ->schema([
                    TextInput::make('barcode')
                        ->label(__('app.products.barcode'))
                        ->dehydrated(false)
                        ->live(debounce: 500)
                        ->extraInputAttributes(['x-on:keydown.enter.prevent' => ''])
                        ->suffixAction(BarcodeScanAction::make())
                        ->afterStateUpdated(fn (Set $set, ?string $state): mixed => $set(
                            'product_id',
                            filled($state) ? Product::query()->where('made_in_house', false)->where('barcode', trim($state))->value('id') : null,
                        ))
                        ->helperText(__('app.products.receive_help')),
                    Select::make('product_id')
                        ->label(__('app.products.singular'))
                        ->options(fn (): array => Product::query()->where('made_in_house', false)->orderBy('name')->pluck('name', 'id')->all())
                        ->searchable()
                        ->required(),
                    ProductResource::quantityField(),
                    ProductResource::documentField(),
                ])
                ->action(fn (array $data) => ProductResource::receive(Product::findOrFail($data['product_id']), (int) $data['quantity'], $data['note'] ?? null)),
            CreateAction::make()
                ->label(__('app.products.new'))
                ->icon('heroicon-m-plus')
                ->modalWidth('md')
                ->mutateDataUsing(fn (array $data): array => self::normalise($data))
                ->after(function (Product $record): void {
                    if ($record->stock !== 0) {
                        $record->recordMovement(StockMovementType::Initial, $record->stock);
                    }
                }),
        ];
    }

    /**
     * Drinks made at the gym carry no barcode and no stock.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function normalise(array $data): array
    {
        if ($data['made_in_house'] ?? false) {
            return [...$data, 'barcode' => null, 'stock' => 0];
        }

        return $data;
    }
}
