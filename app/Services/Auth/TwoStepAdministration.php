<?php

namespace App\Services\Auth;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * What an administrator can do about a colleague's two-step sign-in.
 */
class TwoStepAdministration
{
    /**
     * Signs the colleague out too: whoever holds the lost phone may still have a
     * session open, and could otherwise link a phone of their own.
     */
    public function reset(User $user, User $actor): void
    {
        $user->resetTwoStepSignIn();
        $this->endSessions($user);
        $this->record($user, $actor, 'reset');
    }

    public function disable(User $user, User $actor, ?CarbonInterface $until): void
    {
        $user->resetTwoStepSignIn();
        $user->forceFill(['two_step_exempt' => true, 'two_step_exempt_until' => $until])->save();
        $this->record($user, $actor, 'disabled');
    }

    public function enable(User $user, User $actor): void
    {
        $user->forceFill(['two_step_exempt' => false, 'two_step_exempt_until' => null])->save();
        $this->record($user, $actor, 'enabled');
    }

    public function signOut(User $user, User $actor): void
    {
        $this->endSessions($user);
        $this->record($user, $actor, 'signed_out');
    }

    private function endSessions(User $user): void
    {
        $user->forceFill(['remember_token' => Str::random(60)])->save();
        $user->tokens()->delete();

        if (config('session.driver') !== 'database') {
            return;
        }

        $sessions = DB::connection(config('session.connection'))->table(config('session.table'));

        // Members sign in through the same table, so an id alone may belong to a member.
        $ids = (clone $sessions)->where('user_id', $user->getKey())->get(['id', 'payload'])
            ->filter(fn (object $session): bool => str_contains($this->payload($session->payload), 'login_web_'))
            ->pluck('id');

        $sessions->whereIn('id', $ids)->delete();
    }

    private function payload(string $stored): string
    {
        $payload = (string) base64_decode($stored);

        return config('session.encrypt') ? (string) rescue(fn (): mixed => Crypt::decrypt($payload), '', false) : $payload;
    }

    private function record(User $user, User $actor, string $change): void
    {
        $user->forceFill([
            'two_step_last_change' => $change,
            'two_step_changed_by' => $actor->name,
            'two_step_changed_at' => now(),
        ])->save();

        Log::info('Two-step sign-in changed by an administrator.', [
            'change' => $change,
            'user_id' => $user->getKey(),
            'actor_id' => $actor->getKey(),
        ]);
    }
}
