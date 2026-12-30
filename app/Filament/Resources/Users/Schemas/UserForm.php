<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Helpers\Helpers;
use App\Models\User;
use App\Services\Users\RoleAssignmentGuard;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class UserForm
{
    /**
     * Configure the user form schema.
     */
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make()
                    ->columns(4)
                    ->schema([
                        FileUpload::make('photo')
                            ->label(__('app.fields.photo'))
                            ->imageEditor()
                            ->preserveFilenames()
                            ->maxSize(1024 * 1024 * 10)
                            ->disk('public')
                            ->directory('images')
                            ->image()
                            ->placeholder(__('app.placeholders.upload_photo'))
                            ->loadingIndicatorPosition('left')
                            ->panelAspectRatio('6:5')
                            ->panelLayout('integrated')
                            ->removeUploadedFileButtonPosition('right')
                            ->uploadButtonPosition('left')
                            ->uploadProgressIndicatorPosition('left'),
                        Grid::make()
                            ->columns(3)
                            ->schema([
                                Group::make()
                                    ->schema([
                                        TextInput::make('name')
                                            ->label(__('app.fields.name'))
                                            ->required()
                                            ->placeholder(__('app.placeholders.example_full_name')),
                                        TextInput::make('email')
                                            ->label(__('app.fields.email'))
                                            ->email()
                                            ->required()
                                            ->placeholder(__('app.placeholders.example_email'))
                                            ->unique(ignorable: fn ($record) => $record)
                                            ->prefixIcon('heroicon-m-envelope'),
                                    ])->columns(2)->columnSpanFull(),
                                Select::make('role')
                                    ->label(__('app.fields.role'))
                                    ->relationship(
                                        'roles',
                                        'name',
                                        fn (Builder $query): Builder => $query->whereKey(self::assignableRoleIds()),
                                    )
                                    ->in(fn (): array => self::assignableRoleIds())
                                    ->getOptionLabelFromRecordUsing(
                                        fn ($record): string => Str::headline($record->name)
                                    ),
                                TextInput::make('password')
                                    ->label(__('app.fields.password'))
                                    ->password()
                                    ->hiddenOn(['view'])
                                    ->dehydrated(fn ($state): bool => filled($state))
                                    ->required(fn (string $operation): bool => $operation === 'create')
                                    ->revealable(),
                                TextInput::make('password_confirmation')
                                    ->label(__('app.fields.password_confirmation'))
                                    ->password()
                                    ->hiddenOn(['view'])
                                    ->revealable()
                                    ->required(fn (callable $get): bool => filled($get('password')))
                                    ->same('password'),
                            ])
                            ->columnSpan(3),
                    ]),
                Section::make(__('app.ui.optional_details'))
                    ->description(__('app.ui.user_optional_details_hint'))
                    ->collapsible()
                    ->collapsed(fn (string $operation): bool => $operation === 'create')
                    ->schema([
                        Group::make()
                            ->columns(['default' => 1, 'md' => 3])
                            ->schema([
                                TextInput::make('contact')
                                    ->label(__('app.fields.contact'))
                                    ->prefixIcon('heroicon-m-phone')
                                    ->tel()
                                    ->placeholder(__('app.placeholders.example_phone'))
                                    ->maxLength(20)
                                    ->regex('/^\+?[0-9\s\-\(\)]+$/'), // Allows +, digits, spaces, dashes, and parentheses
                                Select::make('gender')
                                    ->label(__('app.fields.gender'))
                                    ->options([
                                        'male' => __('app.options.gender.male'),
                                        'female' => __('app.options.gender.female'),
                                        'other' => __('app.options.gender.other'),
                                    ]),
                                DatePicker::make('dob')
                                    ->label(__('app.fields.dob')),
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
                                            ->searchable()
                                            ->preload()
                                            ->reactive()
                                            ->afterStateUpdated(fn (callable $set): array => [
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
                                            ->numeric()
                                            ->label(__('app.fields.pincode'))
                                            ->placeholder(__('app.placeholders.pincode')),
                                    ])->columns(4),
                            ]),
                    ]),
            ]);
    }

    /**
     * @return list<int>
     */
    private static function assignableRoleIds(): array
    {
        $actor = auth()->user();

        return $actor instanceof User ? app(RoleAssignmentGuard::class)->assignableRoleIds($actor) : [];
    }
}
