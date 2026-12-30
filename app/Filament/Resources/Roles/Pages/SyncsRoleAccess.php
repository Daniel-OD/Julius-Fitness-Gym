<?php

namespace App\Filament\Resources\Roles\Pages;

use App\Support\Roles\RoleAccess;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

trait SyncsRoleAccess
{
    /** @var array<string, array{level?: string|null, delete?: bool|null}> */
    protected array $access = [];

    protected ?bool $deskSales = null;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function pullAccess(array $data): array
    {
        $this->access = $data['access'] ?? [];
        $this->deskSales = isset($data['desk_sales']) ? (bool) $data['desk_sales'] : null;
        unset($data['access'], $data['desk_sales']);

        return $data;
    }

    protected function syncAccess(Role $role): void
    {
        $permissions = RoleAccess::apply($role->permissions()->pluck('name')->all(), $this->access);

        if ($this->deskSales !== null) {
            $permissions = array_values(array_diff($permissions, [RoleAccess::DESK_SALES]));

            if ($this->deskSales) {
                $permissions[] = RoleAccess::DESK_SALES;
            }
        }

        $role->syncPermissions(array_map(
            fn (string $name) => Permission::findOrCreate($name, $role->guard_name),
            $permissions,
        ));
    }
}
