<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\NutritionPlan;
use App\Policies\Concerns\ChecksFitnessMemberAccess;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class NutritionPlanPolicy
{
    use ChecksFitnessMemberAccess;
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:NutritionPlan');
    }

    public function view(AuthUser $authUser, NutritionPlan $nutritionPlan): bool
    {
        return $authUser->can('View:NutritionPlan')
            && $this->canAccessMember($authUser, $nutritionPlan->member);
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:NutritionPlan');
    }

    public function update(AuthUser $authUser, NutritionPlan $nutritionPlan): bool
    {
        return $authUser->can('Update:NutritionPlan')
            && $this->canAccessMember($authUser, $nutritionPlan->member);
    }

    public function delete(AuthUser $authUser, NutritionPlan $nutritionPlan): bool
    {
        return $authUser->can('Delete:NutritionPlan')
            && $this->canAccessMember($authUser, $nutritionPlan->member);
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:NutritionPlan');
    }

    public function restore(AuthUser $authUser, NutritionPlan $nutritionPlan): bool
    {
        return $authUser->can('Restore:NutritionPlan')
            && $this->canAccessMember($authUser, $nutritionPlan->member);
    }

    public function forceDelete(AuthUser $authUser, NutritionPlan $nutritionPlan): bool
    {
        return $authUser->can('ForceDelete:NutritionPlan')
            && $this->canAccessMember($authUser, $nutritionPlan->member);
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:NutritionPlan');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:NutritionPlan');
    }

    public function replicate(AuthUser $authUser, NutritionPlan $nutritionPlan): bool
    {
        return $authUser->can('Replicate:NutritionPlan')
            && $this->canAccessMember($authUser, $nutritionPlan->member);
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:NutritionPlan');
    }
}
