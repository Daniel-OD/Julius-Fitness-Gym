<?php

namespace App\Filament\Resources\Roles\Pages;

use App\Filament\Resources\Roles\RoleResource;
use App\Support\Roles\RoleAccess;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Spatie\Permission\Models\Role;

class ViewRole extends ViewRecord
{
    protected static string $resource = RoleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }

    #[\Override]
    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var Role $role */
        $role = $this->getRecord();
        $permissions = $role->permissions()->pluck('name')->all();
        $data['access'] = RoleAccess::choices($permissions);
        $data['desk_sales'] = in_array(RoleAccess::DESK_SALES, $permissions, true);

        return $data;
    }
}
