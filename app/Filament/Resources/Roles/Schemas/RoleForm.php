<?php

namespace App\Filament\Resources\Roles\Schemas;

use App\Support\Roles\RoleAccess;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Spatie\Permission\Models\Role;

class RoleForm
{
    /** Roles the application itself depends on; their names stay as they are. */
    public const SYSTEM_ROLES = ['super_admin', 'owner', 'employee', 'client'];

    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')
                ->label(__('app.role_access.name'))
                ->required()
                ->maxLength(255)
                ->unique(ignoreRecord: true)
                ->visible(fn (?Role $record): bool => ! in_array($record?->name, self::SYSTEM_ROLES, true))
                ->columnSpanFull(),
            Section::make()
                ->description(fn (?Role $record): string => __('app.role_access.intro.'.match ($record?->name) {
                    'super_admin', 'employee', 'client' => $record->name,
                    default => 'default',
                }))
                ->schema([
                    ...array_map(self::area(...), array_keys(RoleAccess::AREAS)),
                    Toggle::make('desk_sales')
                        ->label(__('app.role_access.desk_sales.label'))
                        ->helperText(__('app.role_access.desk_sales.help'))
                        ->visible(fn (?Role $record): bool => $record?->name === 'employee'),
                ])
                ->columnSpanFull(),
        ]);
    }

    private static function area(string $area): Grid
    {
        // Employees are limited to the reception panel, and the super admin and portal
        // clients do not depend on these permissions at all.
        $isVisible = fn (?Role $record): bool => match ($record?->name) {
            'super_admin', 'client' => false,
            'employee' => $area === 'reception',
            default => true,
        };

        return Grid::make(['default' => 1, 'lg' => 4])
            ->schema([
                ToggleButtons::make("access.{$area}.level")
                    ->label(__("app.role_access.areas.{$area}.label"))
                    ->helperText(__("app.role_access.areas.{$area}.help"))
                    ->options([
                        RoleAccess::NONE => __('app.role_access.levels.none'),
                        RoleAccess::VIEW => __('app.role_access.levels.view'),
                        RoleAccess::EDIT => __('app.role_access.levels.edit'),
                    ])
                    ->default(RoleAccess::NONE)
                    ->required()
                    ->markAsRequired(false)
                    ->grouped()
                    ->extraFieldWrapperAttributes(['class' => 'jf-role-level'])
                    ->live()
                    ->columnSpan(['lg' => 3]),
                Toggle::make("access.{$area}.delete")
                    ->label(__('app.role_access.can_delete'))
                    ->default(false)
                    ->disabled(fn (Get $get): bool => $get("access.{$area}.level") === RoleAccess::NONE)
                    ->dehydrated(),
            ])
            ->visible($isVisible);
    }
}
