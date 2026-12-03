<?php

namespace App\Rules;

use App\Models\WorkoutPlanDay;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A workout log may only point at a day of the logging member's own plan.
 */
final class OwnWorkoutPlanDay implements ValidationRule
{
    public function __construct(private readonly int $memberId) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $owned = WorkoutPlanDay::query()
            ->whereKey($value)
            ->whereRelation('plan', 'member_id', $this->memberId)
            ->exists();

        if (! $owned) {
            $fail('validation.exists')->translate();
        }
    }
}
