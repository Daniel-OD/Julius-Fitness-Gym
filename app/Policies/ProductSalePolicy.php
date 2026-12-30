<?php

namespace App\Policies;

use App\Models\User;

/**
 * Products, stock and sales history are managed by administrators only.
 * Employees sell through the reception screen, guarded by the desk sales permission.
 */
class ProductSalePolicy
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
