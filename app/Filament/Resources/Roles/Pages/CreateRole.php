<?php

namespace App\Filament\Resources\Roles\Pages;

use App\Filament\Resources\Roles\RoleResource;
use Filament\Resources\Pages\CreateRecord;
use Spatie\Permission\Models\Role;

class CreateRole extends CreateRecord
{
    use SyncsRoleAccess;

    protected static string $resource = RoleResource::class;

    #[\Override]
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return [...$this->pullAccess($data), 'guard_name' => 'web'];
    }

    protected function afterCreate(): void
    {
        /** @var Role $role */
        $role = $this->getRecord();
        $this->syncAccess($role);
    }
}
