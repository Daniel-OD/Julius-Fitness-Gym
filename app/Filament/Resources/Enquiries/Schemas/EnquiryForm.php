<?php

namespace App\Filament\Resources\Enquiries\Schemas;

use App\Helpers\Helpers;
use App\Models\Service;
use App\Models\User;
use App\Support\InitialsAvatar;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Blade;

class EnquiryForm
{
    /**
     * Configure the enquiry form schema.
     */
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make(__('app.ui.details'))
                    ->schema([
                        TextInput::make('name')
                            ->label(__('app.fields.name'))
                            ->required()
                            ->maxLength(255)
                            ->placeholder(__('app.placeholders.example_full_name')),
                        TextInput::make('email')
                            ->label(__('app.fields.email'))
                            ->email()
                            ->live(onBlur: true)
                            ->placeholder(__('app.placeholders.example_email'))
                            ->unique('enquiries', 'email', ignoreRecord: true),
                        TextInput::make('contact')
                            ->label(__('app.fields.contact'))
                            ->tel()
                            ->required()
                            ->placeholder(__('app.placeholders.example_phone')),
                    ])->columns(3)->columnSpanFull(),
                Section::make(__('app.ui.follow_details'))
                    ->schema([
                        Repeater::make('followUps')
                            ->relationship('followUps')
                            ->itemLabel('')
                            ->hiddenLabel()
                            ->columnSpanFull()
                            ->extraAttributes(['class' => 'new_enquiry_follow_up'])
                            ->schema([
                                Select::make('method')
                                    ->options([
                                        'call' => __('app.options.follow_up_method.call'),
                                        'email' => __('app.options.follow_up_method.email'),
                                        'in_person' => __('app.options.follow_up_method.in_person'),
                                        'whatsapp' => __('app.options.follow_up_method.whatsapp'),
                                        'other' => __('app.options.follow_up_method.other'),
                                    ])->default('call')
                                    ->required()
                                    ->label(__('app.fields.follow_up_method'))
                                    ->placeholder(__('app.placeholders.select_follow_up_method')),
                                DatePicker::make('schedule_date')
                                    ->label(__('app.fields.due_date'))
                                    ->default(fn (): string => now()->addDay()->toDateString())
                                    ->required(),
                            ])
                            ->columns(2)
                            ->maxItems(1)
                            ->deletable(false),
                    ])
                    ->hiddenOn('edit'),
                Section::make(__('app.ui.optional_details'))
                    ->description(__('app.ui.enquiry_optional_details_hint'))
                    ->collapsible()
                    ->collapsed(fn (string $operation): bool => $operation === 'create')
                    ->columnSpanFull()
                    ->schema([
                        Group::make()
                            ->columns(['default' => 1, 'md' => 3])
                            ->schema([
                                DatePicker::make('dob')
                                    ->label(__('app.fields.dob')),
                                DatePicker::make('date')
                                    ->label(__('app.fields.date'))
                                    ->default(now()),
                                Radio::make('gender')
                                    ->options([
                                        'male' => __('app.options.gender.male'),
                                        'female' => __('app.options.gender.female'),
                                        'other' => __('app.options.gender.other'),
                                    ])
                                    ->label(__('app.fields.gender'))
                                    ->inline()
                                    ->inlineLabel(false),
                                Select::make('user_id')
                                    ->label(__('app.fields.lead_owner'))
                                    ->placeholder(__('app.placeholders.select_lead_owner'))
                                    ->relationship('user', 'name')
                                    ->required()
                                    ->default(fn (): ?int => Filament::auth()->id())
                                    ->getOptionLabelFromRecordUsing(function (User $record): string {
                                        $name = html_entity_decode($record->name, ENT_QUOTES, 'UTF-8');
                                        $url = $record->getFilamentAvatarUrl() ?? InitialsAvatar::url($name);

                                        return Blade::render(
                                            '<div class="flex items-center gap-2 h-9">
                                            <x-filament::avatar src="{{ $url }}" alt="{{ $name }}" size="sm" />
                                            <span class="ml-2">{{ $name }}</span>
                                         </div>',
                                            compact('url', 'name')
                                        );
                                    })
                                    ->allowHtml(),
                                DatePicker::make('start_by')
                                    ->label(__('app.fields.start_by'))
                                    ->minDate(now())
                                    ->placeholder(now()->format('d-m-Y')),
                            ]),
                        Section::make(__('app.ui.location'))
                            ->schema([
                                Textarea::make('address')
                                    ->label(__('app.fields.address'))
                                    ->placeholder(__('app.placeholders.address_example')),
                                Group::make()
                                    ->schema([
                                        Select::make('country')
                                            ->label(__('app.fields.country'))
                                            ->placeholder(__('app.placeholders.select_country'))
                                            ->options(Helpers::getCountries())
                                            ->reactive()
                                            ->afterStateUpdated(fn ($state, callable $set): array => [
                                                $set('state', null),
                                                $set('city', null),
                                            ]),
                                        Select::make('state')
                                            ->label(__('app.fields.state'))
                                            ->placeholder(__('app.placeholders.select_state'))
                                            ->options(fn ($get): array => Helpers::getStates($get('country')))
                                            ->searchable()
                                            ->reactive(),
                                        Select::make('city')
                                            ->label(__('app.fields.city'))
                                            ->placeholder(__('app.placeholders.select_city'))
                                            ->options(fn ($get): array => Helpers::getCities($get('state')))
                                            ->searchable()
                                            ->reactive(),
                                        TextInput::make('pincode')
                                            ->label(__('app.fields.pincode'))
                                            ->numeric()
                                            ->placeholder(__('app.placeholders.pincode')),
                                    ])->columns(4),
                            ]),
                        Section::make(__('app.ui.preferences'))
                            ->schema([
                                Select::make('interested_in')
                                    ->label(__('app.fields.interested_in'))
                                    ->multiple()
                                    ->placeholder(__('app.placeholders.select_services'))
                                    ->options(fn () => Service::pluck('name', 'name')->toArray()),
                                Select::make('source')
                                    ->options([
                                        'promotions' => __('app.options.source.promotions'),
                                        'word_of_mouth' => __('app.options.source.word_of_mouth'),
                                        'others' => __('app.options.source.others'),
                                    ])->default('promotions')
                                    ->label(__('app.fields.source'))
                                    ->selectablePlaceholder(false),
                                Select::make('goal')
                                    ->options([
                                        'fitness' => __('app.options.goal.fitness'),
                                        'body_building' => __('app.options.goal.body_building'),
                                        'fatloss' => __('app.options.goal.fatloss'),
                                        'weightgain' => __('app.options.goal.weightgain'),
                                        'others' => __('app.options.goal.others'),
                                    ])->default('fitness')
                                    ->label(__('app.fields.goal'))
                                    ->selectablePlaceholder(false),
                            ])->columns(3),
                    ]),
            ]);
    }
}
