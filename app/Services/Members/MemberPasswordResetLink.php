<?php

namespace App\Services\Members;

use App\Models\Member;
use App\Support\SignedMailLink;

/**
 * Signed, short-lived, single-use link through which a member chooses a new password.
 */
final class MemberPasswordResetLink
{
    public const VALID_FOR_MINUTES = 60;

    public function for(Member $member): string
    {
        return SignedMailLink::temporary(
            'member.password.reset',
            now()->addMinutes(self::VALID_FOR_MINUTES),
            ['member' => $member->getKey(), 'hash' => $this->hash($member)],
        );
    }

    public function matches(Member $member, string $hash): bool
    {
        return hash_equals($this->hash($member), $hash);
    }

    /**
     * Covers the current password, so the link dies as soon as it changes.
     */
    private function hash(Member $member): string
    {
        return hash_hmac('sha256', $member->email.'|'.$member->password, (string) config('app.key'));
    }
}
