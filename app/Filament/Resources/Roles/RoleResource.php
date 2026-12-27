<?php

namespace App\Filament\Resources\Roles;

use App\Filament\Resources\Roles\Pages\CreateRole;
use App\Filament\Resources\Roles\Pages\EditRole;
use App\Filament\Resources\Roles\Pages\ListRoles;
use App\Filament\Resources\Roles\Pages\ViewRole;
use App\Filament\Resources\Roles\Schemas\RoleForm;
use BezhanSalleh\FilamentShield\Resources\Roles\RoleResource as ShieldRoleResource;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;

/**
 * Replaces Shield's role screen (one checkbox per permission) with one choice per area.
 */
class RoleResource extends ShieldRoleResource
{
    #[\Override]
    public static function form(Schema $schema): Schema
    {
        return RoleForm::configure($schema);
    }

    #[\Override]
    public static function getRecordTitle(?Model $record): ?string
    {
        $name = $record?->getAttribute('name');

        return in_array($name, RoleForm::SYSTEM_ROLES, true) ? __("app.role_access.names.{$name}") : $name;
    }

    #[\Override]
    public static function getPages(): array
    {
        return [
            'index' => ListRoles::route('/'),
            'create' => CreateRole::route('/create'),
            'view' => ViewRole::route('/{record}'),
            'edit' => EditRole::route('/{record}/edit'),
        ];
    }
}
