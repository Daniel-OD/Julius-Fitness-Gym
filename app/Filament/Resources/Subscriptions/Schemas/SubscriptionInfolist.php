<?php

namespace App\Filament\Resources\Subscriptions\Schemas;

use App\Helpers\Helpers;
use App\Models\Subscription;
use App\Support\AppConfig;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\HtmlString;

class SubscriptionInfolist
{
    /**
     * Configure the subscription "view" infolist schema.
     */
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make()
                    ->heading(function (Subscription $record): HtmlString {
                        $status = $record->status;

                        if ($status === null) {
                            return new HtmlString(e(__('app.ui.details')));
                        }

                        $html = Blade::render(
                            '<x-filament::badge class="inline-flex ml-2" :color="$color">
                                {{ $label }}
                            </x-filament::badge>',
                            [
                                'color' => $status->getColor(),
                                'label' => $status->getLabel(),
                            ]
                        );

                        return new HtmlString(e(__('app.ui.details')).' '.$html);
                    })
                    ->schema([
                        TextEntry::make('member')
                            ->label(__('app.fields.member'))
                            ->columnSpan(2)
                            ->formatStateUsing(fn ($record): string => "{$record->member->code} – {$record->member->name}"),
                        TextEntry::make('plan')
                            ->label(__('app.fields.plan'))
                            ->columnSpan(2)
                            ->formatStateUsing(fn ($record): string => "{$record->plan->code} – {$record->plan->name}"),
                        TextEntry::make('start_date')
                            ->label(__('app.fields.start_date'))
                            ->date(),
                        TextEntry::make('end_date')
                            ->label(__('app.fields.end_date'))
                            ->date(),
                    ])->columns(6),
                Section::make(__('app.billing.free'))
                    ->visible(fn (Subscription $record): bool => $record->is_free && FreeSubscriptionFields::allowed())
                    ->columns(['default' => 2, 'md' => 4])
                    ->schema([
                        TextEntry::make('free_reason')
                            ->label(__('app.fields.free_reason'))
                            ->columnSpanFull(),
                        TextEntry::make('freeGrantedBy.name')
                            ->label(__('app.fields.free_granted_by'))
                            ->placeholder('—'),
                        TextEntry::make('free_granted_at')
                            ->label(__('app.fields.free_granted_at'))
                            ->dateTime('d.m.Y H:i', AppConfig::timezone()),
                        TextEntry::make('free_value')
                            ->label(__('app.fields.free_value'))
                            ->formatStateUsing(fn (Subscription $record): string => Helpers::formatCurrency((float) $record->free_value)),
                    ]),
            ]);
    }
}
