<?php

namespace App\Services\Members;

use App\Models\Member;
use Illuminate\Support\Facades\URL;

/**
 * Signed, expiring link through which a passwordless member sets a first password.
 */
final class MemberPasswordSetupLink
{
    private const VALID_FOR_DAYS = 7;

    public function for(Member $member): string
    {
        return URL::temporarySignedRoute(
            'member.set-password.confirm',
            now()->addDays(self::VALID_FOR_DAYS),
            ['member' => $member->getKey(), 'hash' => $this->hash($member)],
        );
    }

    public function matches(Member $member, string $hash): bool
    {
        return blank($member->password) && hash_equals($this->hash($member), $hash);
    }

    private function hash(Member $member): string
    {
        return sha1((string) $member->email);
    }
}
