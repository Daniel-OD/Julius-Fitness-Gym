<?php

namespace App\Support;

use App\Models\User;

/**
 * How a staff account's two-step sign-in is shown to administrators.
 */
class TwoStepStatus
{
    public static function label(User $user): string
    {
        return match (true) {
            $user->hasTwoStepSignIn() => __('app.two_step.on'),
            ! $user->isTwoStepExempt() => __('app.two_step.not_set_up'),
            $user->two_step_exempt_until === null => __('app.two_step.off'),
            default => __('app.two_step.off_until', ['date' => $user->two_step_exempt_until->format('d.m.Y H:i')]),
        };
    }

    public static function color(User $user): string
    {
        return match (true) {
            $user->hasTwoStepSignIn() => 'success',
            $user->isTwoStepExempt() => 'danger',
            default => 'warning',
        };
    }

    public static function lastChange(User $user): ?string
    {
        if ($user->two_step_last_change === null || $user->two_step_changed_at === null) {
            return null;
        }

        return __('app.two_step.last_change', [
            'change' => __('app.two_step.changes.'.$user->two_step_last_change),
            'name' => $user->two_step_changed_by,
            'date' => $user->two_step_changed_at->format('d.m.Y H:i'),
        ]);
    }
}
