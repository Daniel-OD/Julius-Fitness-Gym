<?php

namespace App\Policies;

use App\Models\User;
use App\Services\Users\RoleAssignmentGuard;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class UserPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:User');
    }

    public function view(AuthUser $authUser): bool
    {
        return $authUser->can('View:User');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:User');
    }

    public function update(AuthUser $authUser, ?AuthUser $target = null): bool
    {
        return $authUser->can('Update:User') && $this->manages($authUser, $target);
    }

    public function delete(AuthUser $authUser, ?AuthUser $target = null): bool
    {
        return $authUser->can('Delete:User') && $this->manages($authUser, $target);
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:User');
    }

    public function restore(AuthUser $authUser, ?AuthUser $target = null): bool
    {
        return $authUser->can('Restore:User') && $this->manages($authUser, $target);
    }

    public function forceDelete(AuthUser $authUser, ?AuthUser $target = null): bool
    {
        return $authUser->can('ForceDelete:User') && $this->manages($authUser, $target);
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:User');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:User');
    }

    public function replicate(AuthUser $authUser): bool
    {
        return $authUser->can('Replicate:User');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:User');
    }

    private function manages(AuthUser $authUser, ?AuthUser $target): bool
    {
        if (! $target instanceof User || ! $authUser instanceof User) {
            return true;
        }

        return app(RoleAssignmentGuard::class)->canManage($authUser, $target);
    }
}
