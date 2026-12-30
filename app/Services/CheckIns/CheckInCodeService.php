<?php

namespace App\Services\CheckIns;

use App\Models\Member;
use Illuminate\Support\Facades\Cache;

/**
 * The changing code a member shows from their phone. It renews every
 * PERIOD_SECONDS, works once, and a screenshot stops working within a minute.
 *
 * Only letters, digits and dashes, so a keyboard-mode reader types it the same
 * way on any keyboard layout.
 */
class CheckInCodeService
{
    public const int PERIOD_SECONDS = 30;

    /** Earlier periods still accepted, for slow phones and slow hands. */
    private const int TOLERATED_PERIODS = 1;

    private const string PATTERN = '/^jg-(\d+)-(\d+)-([a-f0-9]{16})$/i';

    public function issue(Member $member): string
    {
        $period = $this->currentPeriod();

        return 'JG-'.$member->id.'-'.$period.'-'.$this->signature($member, $period);
    }

    public function secondsUntilRenewal(): int
    {
        return self::PERIOD_SECONDS - (now()->getTimestamp() % self::PERIOD_SECONDS);
    }

    public function isLiveCode(string $code): bool
    {
        return preg_match(self::PATTERN, $code) === 1;
    }

    /**
     * Check a live code and use it up.
     *
     * @return array{member: Member|null, problem: 'invalid'|'expired'|'used'|null}
     */
    public function redeem(string $code): array
    {
        if (preg_match(self::PATTERN, $code, $parts) !== 1) {
            return ['member' => null, 'problem' => 'invalid'];
        }

        [, $memberId, $period, $signature] = $parts;
        $member = Member::find((int) $memberId);

        if (! $member || blank($member->checkin_token) || ! hash_equals($this->signature($member, (int) $period), strtolower($signature))) {
            return ['member' => null, 'problem' => 'invalid'];
        }

        $age = $this->currentPeriod() - (int) $period;

        if ($age < 0 || $age > self::TOLERATED_PERIODS) {
            return ['member' => $member, 'problem' => 'expired'];
        }

        $lifetime = self::PERIOD_SECONDS * (self::TOLERATED_PERIODS + 2);

        if (! Cache::add("checkin-code:{$member->id}:{$period}", true, $lifetime)) {
            return ['member' => $member, 'problem' => 'used'];
        }

        return ['member' => $member, 'problem' => null];
    }

    private function currentPeriod(): int
    {
        return intdiv(now()->getTimestamp(), self::PERIOD_SECONDS);
    }

    private function signature(Member $member, int $period): string
    {
        $key = config('app.key').'|'.$member->checkin_token;

        return substr(hash_hmac('sha256', "{$member->id}|{$period}", $key), 0, 16);
    }
}
