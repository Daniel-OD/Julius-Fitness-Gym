<?php

namespace App\Policies;

use App\Models\User;

/**
 * The history and the export are for administrators. Employees close the day
 * from the reception screen, guarded by the desk sales permission.
 */
class DayClosingPolicy
{
    public function before(User $user): bool
    {
        return $user->isAdministrator();
    }

    public function viewAny(User $user): bool
    {
        return $user->isAdministrator();
    }
}
