<?php

namespace App\Services\Users;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Spatie\Permission\Models\Role;

/**
 * Stops user management from being used to gain, or take over, wider rights.
 */
final class RoleAssignmentGuard
{
    private const NAMED_ROLES = ['super_admin', 'owner'];

    /**
     * @param  iterable<Role>  $roles
     */
    public function canAssign(User $actor, iterable $roles): bool
    {
        if ($actor->hasRole('super_admin')) {
            return true;
        }

        $ownPermissions = $actor->getAllPermissions()->pluck('name');

        foreach ($roles as $role) {
            $allowed = in_array($role->name, self::NAMED_ROLES, true)
                ? $actor->hasRole($role->name)
                : $role->permissions->pluck('name')->diff($ownPermissions)->isEmpty();

            if (! $allowed) {
                return false;
            }
        }

        return true;
    }

    /**
     * Refuse a role definition that would carry a reserved name or a permission
     * the actor does not hold.
     *
     * @param  iterable<string>  $permissions
     */
    public function authorizeDefinition(User $actor, string $name, iterable $permissions): void
    {
        if ($actor->hasRole('super_admin')) {
            return;
        }

        abort_if(in_array($name, self::NAMED_ROLES, true) && ! $actor->hasRole($name), 403);

        $ownPermissions = $actor->getAllPermissions()->pluck('name');

        abort_unless(collect($permissions)->diff($ownPermissions)->isEmpty(), 403);
    }

    /**
     * @return list<int>
     */
    public function assignableRoleIds(User $actor): array
    {
        return Role::query()
            ->with('permissions')
            ->get()
            ->filter(fn (Role $role): bool => $this->canAssign($actor, [$role]))
            ->map(fn (Role $role): int => (int) $role->getKey())
            ->values()
            ->all();
    }

    public function canManage(User $actor, User $target): bool
    {
        if ($actor->is($target)) {
            return true;
        }

        /** @var Collection<int, Role> $roles */
        $roles = $target->roles()->with('permissions')->get();

        return $this->canAssign($actor, $roles);
    }
}
