<?php

declare(strict_types=1);

namespace App\Filament\Resources\Plans\Schemas;

use App\Enums\Status;
use App\Helpers\Helpers;
use App\Models\Plan;
use App\Models\Service;
use App\Support\Data;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\HtmlString;

class PlanForm
{
    /**
     * Configure the plan form schema.
     */
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Fieldset::make()
                    ->label(function (Get $get): HtmlString {
                        $rawStatus = $get('status');
                        $status = Status::tryFrom(Data::string($rawStatus, Status::Active->value)) ?? Status::Active;
                        $html = Blade::render(
                            '<x-filament::badge class="inline-flex ml-2" :color="$color">
                                {{ $label }}
                            </x-filament::badge>',
                            [
                                'color' => $status->getColor(),
                                'label' => $status->getLabel(),
                            ]
                        );

                        return new HtmlString($html);
                    })
                    ->schema([
                        TextInput::make('name')
                            ->label(__('app.fields.name'))
                            ->placeholder(__('app.placeholders.plan_name'))
                            ->unique(ignoreRecord: true)
                            ->required()
                            ->columnSpanFull(),
                        TextInput::make('amount')
                            ->placeholder(__('app.placeholders.plan_amount'))
                            ->numeric()
                            ->minValue(0)
                            ->prefix(Helpers::getCurrencySymbol())
                            ->label(__('app.fields.amount'))
                            ->required(),
                        TextInput::make('days')
                            ->required()
                            ->placeholder(__('app.placeholders.plan_days'))
                            ->numeric()
                            ->minValue(1)
                            ->datalist(['30', '90', '180', '365'])
                            ->label(__('app.fields.days')),
                        Select::make('service_id')
                            ->label(__('app.fields.service'))
                            ->relationship(name: 'service', titleAttribute: 'name')
                            ->preload()
                            ->default(fn (): ?int => Service::query()->oldest('id')->value('id'))
                            ->placeholder(__('app.placeholders.select_service'))
                            ->required(),
                        Section::make(__('app.ui.optional_details'))
                            ->description(__('app.ui.plan_optional_details_hint'))
                            ->collapsed()
                            ->columnSpanFull()
                            ->schema([
                                TextInput::make('code')
                                    ->placeholder(__('app.placeholders.plan_code'))
                                    ->label(__('app.fields.code'))
                                    ->default(fn (): string => self::nextCode())
                                    ->unique(ignoreRecord: true)
                                    ->required(),
                                TextInput::make('description')
                                    ->placeholder(__('app.placeholders.plan_description'))
                                    ->label(__('app.fields.description')),
                            ]),
                    ])->columns(['default' => 1, 'sm' => 3]),
            ]);
    }

    /**
     * A code nobody has used yet, so reception does not have to invent one.
     */
    private static function nextCode(): string
    {
        $number = (int) Plan::withTrashed()->max('id');

        do {
            $code = 'PLN-'.++$number;
        } while (Plan::withTrashed()->where('code', $code)->exists());

        return $code;
    }
}
