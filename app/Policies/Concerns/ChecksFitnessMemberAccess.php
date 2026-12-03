<?php

namespace App\Policies\Concerns;

use App\Models\Member;
use App\Models\User;
use App\Support\Fitness\InstructorAccess;
use Illuminate\Foundation\Auth\User as AuthUser;

trait ChecksFitnessMemberAccess
{
    /**
     * Plans of a deleted member are left to administrators only.
     */
    protected function canAccessMember(AuthUser $authUser, ?Member $member): bool
    {
        if (! $authUser instanceof User) {
            return false;
        }

        if ($member === null) {
            return $authUser->isAdministrator();
        }

        return InstructorAccess::canAccessMember($authUser, $member);
    }
}
