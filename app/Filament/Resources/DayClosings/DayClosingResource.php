<?php

namespace App\Filament\Resources\DayClosings;

use App\Filament\Resources\DayClosings\Pages\ListDayClosings;
use App\Helpers\Helpers;
use App\Models\DayClosing;
use App\Services\Closing\DayClosingService;
use App\Support\AppConfig;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class DayClosingResource extends Resource
{
    protected static ?string $model = DayClosing::class;

    protected static bool $hasTitleCaseModelLabel = false;

    #[\Override]
    public static function getModelLabel(): string
    {
        return __('app.closing.singular');
    }

    #[\Override]
    public static function getPluralModelLabel(): string
    {
        return __('app.closing.history');
    }

    #[\Override]
    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('author'))
            ->columns([
                TextColumn::make('date')
                    ->label(__('app.fields.date'))
                    ->date('d.m.Y')
                    ->description(fn (DayClosing $record): ?string => self::status($record))
                    ->sortable(),
                self::difference('cash_difference', fn (DayClosing $record): float => $record->cashDifference()),
                self::difference('z_difference', fn (DayClosing $record): float => $record->zDifference()),
                TextColumn::make('counted_cash')
                    ->label(__('app.closing.columns.counted'))
                    ->formatStateUsing(fn (float $state): string => Helpers::formatCurrency($state))
                    ->visibleFrom('md'),
                TextColumn::make('z_total')
                    ->label(__('app.closing.columns.z_total'))
                    ->formatStateUsing(fn (float $state): string => Helpers::formatCurrency($state))
                    ->visibleFrom('md'),
                TextColumn::make('note')
                    ->label(__('app.fields.note'))
                    ->wrap(),
                TextColumn::make('author.name')
                    ->label(__('app.closing.columns.user'))
                    ->description(fn (DayClosing $record): ?string => $record->created_at?->setTimezone(AppConfig::timezone())->format('d.m H:i'))
                    ->visibleFrom('md'),
            ])
            ->defaultSort('id', 'desc');
    }

    /**
     * A later closing replaces an older one; the current one is flagged when the
     * payments of that day changed after it.
     */
    public static function status(DayClosing $record): ?string
    {
        $closings = app(DayClosingService::class);

        if ($closings->latest($record->date->toDateString())?->isNot($record)) {
            return __('app.closing.replaced');
        }

        return $closings->changedSince($record) ? __('app.closing.changed') : null;
    }

    private static function difference(string $name, \Closure $state): TextColumn
    {
        return TextColumn::make($name)
            ->label(__("app.closing.{$name}"))
            ->state($state)
            ->formatStateUsing(fn (float $state): string => $state == 0 ? __('app.closing.matches') : ($state > 0 ? '+' : '').Helpers::formatCurrency($state))
            ->color(fn (float $state): string => $state == 0 ? 'success' : 'danger');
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
            'index' => ListDayClosings::route('/'),
        ];
    }
}
