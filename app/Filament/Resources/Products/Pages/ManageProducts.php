<?php

namespace App\Filament\Resources\Products\Pages;

use App\Enums\StockMovementType;
use App\Filament\Resources\Products\ProductResource;
use App\Models\Product;
use App\Support\Filament\BarcodeScanAction;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Support\Facades\DB;

class ManageProducts extends ManageRecords
{
    private const NEW_PRODUCT = 'new';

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
                ->modalSubmitActionLabel(__('app.desk.save'))
                ->schema(fn (): array => $this->receiveFields())
                ->action(fn (array $data) => $this->receive($data)),
            CreateAction::make()
                ->label(__('app.products.new'))
                ->icon('heroicon-m-plus')
                ->modalWidth('md')
                ->modalSubmitActionLabel(__('app.desk.save'))
                ->createAnother(false)
                ->mutateDataUsing(fn (array $data): array => self::normalise($data))
                ->after(function (Product $record): void {
                    if ($record->stock !== 0) {
                        $record->recordMovement(StockMovementType::Initial, $record->stock);
                    }
                }),
        ];
    }

    /**
     * One form for a delivery, also of a product that is not in the list yet.
     * The product list is the phone's own picker, so it never covers the other fields.
     *
     * @return array<int, Component>
     */
    private function receiveFields(): array
    {
        $products = Product::query()->where('made_in_house', false)->orderBy('name')->pluck('name', 'id')->all();
        $isNew = fn (Get $get): bool => $products === [] || $get('product_id') === self::NEW_PRODUCT;

        return [
            Text::make(__('app.products.first_product'))->visible($products === []),
            TextInput::make('barcode')
                ->label(__('app.products.barcode'))
                ->helperText(fn (Get $get): string => match (true) {
                    ! $isNew($get) => __('app.products.receive_help'),
                    filled($get('barcode')) => __('app.products.new_code'),
                    default => __('app.products.barcode_help'),
                })
                ->maxLength(64)
                ->inputMode('numeric')
                ->live(onBlur: true)
                ->extraInputAttributes(['x-on:keydown.enter.prevent' => '$el.blur()'])
                ->suffixAction(BarcodeScanAction::make())
                ->rule(fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get, $isNew): void {
                    $other = $isNew($get) ? Product::query()->where('barcode', trim((string) $value))->first() : null;

                    if ($other !== null) {
                        $fail(__('app.products.barcode_taken', ['name' => $other->name]));
                    }
                })
                ->afterStateUpdated(function (Set $set, ?string $state): void {
                    if (filled($state)) {
                        $id = Product::query()->where('made_in_house', false)->where('barcode', trim($state))->value('id');
                        $set('product_id', $id ?? self::NEW_PRODUCT);
                    }
                }),
            Select::make('product_id')
                ->label(__('app.products.singular'))
                ->placeholder(__('app.products.choose'))
                ->options([self::NEW_PRODUCT => __('app.products.add_new')] + $products)
                ->default($products === [] ? self::NEW_PRODUCT : null)
                ->visible($products !== [])
                ->required()
                ->live(),
            TextInput::make('name')
                ->label(__('app.fields.name'))
                ->required()
                ->maxLength(255)
                ->visible($isNew),
            ProductResource::priceField()->visible($isNew),
            ProductResource::quantityField(),
            ProductResource::documentField(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function receive(array $data): void
    {
        $id = $data['product_id'] ?? self::NEW_PRODUCT;

        DB::transaction(function () use ($data, $id): void {
            $product = $id === self::NEW_PRODUCT
                ? Product::create([
                    'name' => $data['name'],
                    'price' => $data['price'],
                    'barcode' => trim((string) ($data['barcode'] ?? '')) ?: null,
                ])
                : Product::findOrFail($id);

            ProductResource::receive($product, (int) $data['quantity'], $data['note'] ?? null);
        });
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
