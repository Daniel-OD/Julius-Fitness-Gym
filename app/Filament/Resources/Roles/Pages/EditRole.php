<?php

namespace App\Filament\Resources\Roles\Pages;

use App\Filament\Resources\Roles\RoleResource;
use App\Support\Roles\RoleAccess;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Contracts\Support\Htmlable;
use Spatie\Permission\Models\Role;

class EditRole extends EditRecord
{
    use SyncsRoleAccess;

    protected static string $resource = RoleResource::class;

    #[\Override]
    public function getTitle(): string|Htmlable
    {
        return __('app.role_access.title', ['name' => $this->getRecordTitle()]);
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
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

    #[\Override]
    protected function mutateFormDataBeforeSave(array $data): array
    {
        return $this->pullAccess($data);
    }

    protected function afterSave(): void
    {
        /** @var Role $role */
        $role = $this->getRecord();
        $this->syncAccess($role);
    }
}
