<?php

namespace App\Filament\Resources\Products;

use App\Enums\StockMovementType;
use App\Filament\Resources\Products\Pages\ManageProducts;
use App\Helpers\Helpers;
use App\Models\Product;
use App\Support\Filament\BarcodeScanAction;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static ?string $recordTitleAttribute = 'name';

    #[\Override]
    public static function getModelLabel(): string
    {
        return __('app.products.singular');
    }

    #[\Override]
    public static function getPluralModelLabel(): string
    {
        return __('app.products.plural');
    }

    #[\Override]
    public static function getNavigationBadge(): ?string
    {
        $count = Product::query()->runningOut()->count();

        return $count > 0 ? (string) $count : null;
    }

    #[\Override]
    public static function getNavigationBadgeColor(): string
    {
        return 'danger';
    }

    #[\Override]
    public static function getNavigationBadgeTooltip(): string
    {
        return __('app.products.running_out');
    }

    #[\Override]
    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Toggle::make('made_in_house')
                ->label(__('app.products.made_in_house'))
                ->helperText(__('app.products.made_in_house_help'))
                ->live(),
            TextInput::make('barcode')
                ->label(__('app.products.barcode'))
                ->helperText(__('app.products.barcode_help'))
                ->maxLength(64)
                ->rule(fn (?Product $record): \Closure => function (string $attribute, mixed $value, \Closure $fail) use ($record): void {
                    $other = Product::query()->where('barcode', $value)->whereKeyNot($record?->getKey() ?? 0)->first();

                    if ($other !== null) {
                        $fail(__('app.products.barcode_taken', ['name' => $other->name]));
                    }
                })
                // A USB reader ends with Enter, which must not submit the half-filled form.
                ->extraInputAttributes(['x-on:keydown.enter.prevent' => ''])
                ->suffixAction(BarcodeScanAction::make())
                ->visible(fn (Get $get): bool => ! $get('made_in_house')),
            TextInput::make('name')
                ->label(__('app.fields.name'))
                ->required()
                ->maxLength(255),
            self::priceField(),
            TextInput::make('stock')
                ->label(__('app.products.stock'))
                ->integer()
                ->default(0)
                ->required()
                // Later changes go through "new delivery" or "correct stock", which keep a trace.
                ->visible(fn (Get $get, string $operation): bool => $operation === 'create' && ! $get('made_in_house')),
        ]);
    }

    #[\Override]
    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__('app.fields.name'))
                    ->description(fn (Product $record): ?string => $record->made_in_house ? __('app.products.made_in_house') : null)
                    ->searchable(['name', 'barcode'])
                    ->sortable()
                    ->wrap(),
                TextColumn::make('price')
                    ->label(__('app.products.price'))
                    ->formatStateUsing(fn (mixed $state): string => Helpers::formatCurrency((float) $state))
                    ->sortable(),
                TextColumn::make('stock')
                    ->label(__('app.products.stock'))
                    ->state(fn (Product $record): string => $record->made_in_house ? '—' : (string) $record->stock)
                    ->badge()
                    ->color(fn (Product $record): string => $record->isRunningOut() ? 'danger' : 'gray')
                    ->sortable(),
                TextColumn::make('barcode')
                    ->label(__('app.products.barcode'))
                    ->visibleFrom('md'),
            ])
            ->defaultSort('name')
            ->emptyStateIcon('heroicon-o-shopping-bag')
            ->recordActions([
                Action::make('addStock')
                    ->iconButton()
                    ->label(__('app.products.add_stock'))
                    ->icon('heroicon-o-plus-circle')
                    ->visible(fn (Product $record): bool => ! $record->made_in_house)
                    ->modalWidth('sm')
                    ->modalSubmitActionLabel(__('app.desk.save'))
                    ->schema([self::quantityField(), self::documentField()])
                    ->action(fn (Product $record, array $data) => self::receive($record, (int) $data['quantity'], $data['note'] ?? null)),
                Action::make('correctStock')
                    ->iconButton()
                    ->label(__('app.products.correct_stock'))
                    ->icon('heroicon-o-scale')
                    ->color('gray')
                    ->visible(fn (Product $record): bool => ! $record->made_in_house)
                    ->modalWidth('sm')
                    ->modalSubmitActionLabel(__('app.desk.save'))
                    ->fillForm(fn (Product $record): array => ['stock' => $record->stock])
                    ->schema([
                        TextInput::make('stock')
                            ->label(__('app.products.counted'))
                            ->integer()
                            ->minValue(0)
                            ->required(),
                        TextInput::make('note')
                            ->label(__('app.products.reason'))
                            ->maxLength(255)
                            ->required(),
                    ])
                    ->action(function (Product $record, array $data): void {
                        $difference = (int) $data['stock'] - $record->refresh()->stock;

                        if ($difference !== 0) {
                            $record->moveStock(StockMovementType::Correction, $difference, $data['note']);
                        }
                    }),
                EditAction::make()
                    ->iconButton()
                    ->modalWidth('md')
                    ->mutateDataUsing(fn (array $data): array => ManageProducts::normalise($data)),
                DeleteAction::make()->iconButton(),
            ]);
    }

    public static function priceField(): TextInput
    {
        return TextInput::make('price')
            ->label(__('app.products.price'))
            ->numeric()
            ->inputMode('decimal')
            ->minValue(0.01)
            ->maxValue(99999)
            ->prefix(fn (): string => Helpers::getCurrencySymbol())
            ->required();
    }

    public static function quantityField(): TextInput
    {
        return TextInput::make('quantity')
            ->label(__('app.products.received'))
            ->integer()
            ->minValue(1)
            ->maxValue(100000)
            ->required();
    }

    public static function documentField(): TextInput
    {
        return TextInput::make('note')
            ->label(__('app.products.document'))
            ->maxLength(255);
    }

    public static function receive(Product $product, int $quantity, ?string $note = null): void
    {
        $product->moveStock(StockMovementType::Delivery, $quantity, $note);

        Notification::make()
            ->title(__('app.products.stock_added', ['name' => $product->name, 'stock' => $product->stock]))
            ->success()
            ->send();
    }

    #[\Override]
    public static function getPages(): array
    {
        return [
            'index' => ManageProducts::route('/'),
        ];
    }
}
