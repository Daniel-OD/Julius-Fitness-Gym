<?php

namespace App\Filament\Resources\Roles\Pages;

use App\Support\Roles\RoleAccess;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

trait SyncsRoleAccess
{
    /** @var array<string, array{level?: string|null, delete?: bool|null}> */
    protected array $access = [];

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function pullAccess(array $data): array
    {
        $this->access = $data['access'] ?? [];
        unset($data['access']);

        return $data;
    }

    protected function syncAccess(Role $role): void
    {
        $permissions = RoleAccess::apply($role->permissions()->pluck('name')->all(), $this->access);

        $role->syncPermissions(array_map(
            fn (string $name) => Permission::findOrCreate($name, $role->guard_name),
            $permissions,
        ));
    }
}
