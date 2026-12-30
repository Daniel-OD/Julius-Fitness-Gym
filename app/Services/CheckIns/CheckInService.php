<?php

namespace App\Services\CheckIns;

use App\Enums\CheckInStatus;
use App\Helpers\Helpers;
use App\Jobs\SendGraceEntryNotification;
use App\Models\CheckIn;
use App\Models\Member;
use App\Models\Subscription;
use App\Support\AppConfig;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class CheckInService
{
    private const int DEFAULT_PRESENT_NOW_GRACE_MINUTES = 15;

    private const int MAX_PRESENT_NOW_GRACE_MINUTES = 120;

    private const int RATE_LIMIT_MINUTES = 30;

    /** A second scan this soon after entry or exit is ignored by the self-service screen. */
    private const int KIOSK_PAUSE_MINUTES = 3;

    /** An entry older than this was a forgotten exit, not somebody still training. */
    private const int STALE_SESSION_HOURS = 6;

    /**
     * Subscription statuses that never open the door, whatever their dates say.
     */
    private const array NO_ENTRY_STATUSES = ['cancelled', 'renewed', 'pending_payment'];

    public function __construct(
        private readonly CheckInCodeService $codes,
    ) {}

    /**
     * Handle a QR scan end-to-end: resolve the member by token, decide the
     * outcome (success / grace entry / blocked) and persist the attempt.
     *
     * Grace rule: a member whose latest subscription has expired is allowed
     * one warning entry per expiry period; every later scan is blocked until
     * the subscription is renewed.
     */
    public function recordScan(string $qrToken): CheckInResult
    {
        if (! $this->isEnabled()) {
            return new CheckInResult('error', __('app.checkin.disabled'), 503);
        }

        $member = Member::where('checkin_token', $qrToken)->first();

        if (! $member) {
            return new CheckInResult('error', __('app.checkin.invalid_token'), 404);
        }

        return $this->recordEntry($member);
    }

    public function isEnabled(): bool
    {
        return (bool) data_get(Helpers::getSettings(), 'checkin.enabled', true);
    }

    /**
     * The one place that decides whether a member may enter. Anything that
     * later opens a door should act only on a result with entryRecorded().
     */
    public function recordEntry(Member $member): CheckInResult
    {
        $settings = Helpers::getSettings();

        if ($this->hasOpenSession($member->id)) {
            return new CheckInResult(
                'already_present',
                __('app.checkin.already_present', ['name' => $member->name]),
                422,
                $member,
            );
        }

        $rateLimitKey = "checkin:{$member->id}";

        if (RateLimiter::tooManyAttempts($rateLimitKey, 1)) {
            $seconds = RateLimiter::availableIn($rateLimitKey);

            return new CheckInResult(
                'rate_limited',
                __('app.checkin.rate_limited', ['minutes' => ceil($seconds / 60)]),
                429,
                $member,
            );
        }

        $now = Carbon::now(AppConfig::timezone());
        $subscription = $this->activeSubscriptionFor($member->id, $now);

        if ($subscription) {
            $checkIn = $this->storeEntry($member, $subscription, $now, CheckInStatus::Success);
            RateLimiter::hit($rateLimitKey, self::RATE_LIMIT_MINUTES * 60);

            return new CheckInResult(
                'success',
                __('app.checkin.success', ['name' => $member->name]),
                200,
                $member,
                $subscription,
                $checkIn,
            );
        }

        $latestSubscription = $this->latestSubscriptionFor($member->id);

        if (! $latestSubscription) {
            $checkIn = $this->storeDenied($member, $now, 'no_subscription');

            return new CheckInResult(
                'blocked',
                __('app.checkin.no_active_subscription'),
                422,
                $member,
                null,
                $checkIn,
            );
        }

        $requireActive = (bool) data_get($settings, 'checkin.require_active_subscription', false);

        if ($requireActive) {
            $checkIn = $this->storeDenied($member, $now, 'no_subscription');

            return new CheckInResult(
                'blocked',
                __('app.checkin.no_active_subscription'),
                422,
                $member,
                null,
                $checkIn,
            );
        }

        if ($this->graceEntryUsedSince($member->id, $latestSubscription->end_date)) {
            $checkIn = $this->storeDenied($member, $now, 'expired_grace_used');

            return new CheckInResult(
                'blocked',
                __('app.checkin.blocked_expired', ['name' => $member->name]),
                422,
                $member,
                null,
                $checkIn,
            );
        }

        $checkIn = $this->storeEntry($member, null, $now, CheckInStatus::GraceEntry);
        RateLimiter::hit($rateLimitKey, self::RATE_LIMIT_MINUTES * 60);

        SendGraceEntryNotification::dispatch($checkIn->id);

        return new CheckInResult(
            'grace_entry',
            __('app.checkin.grace_entry', ['name' => $member->name]),
            200,
            $member,
            null,
            $checkIn,
        );
    }

    /**
     * A code read by the gym's reader, at the self-service screen or in the
     * background at reception. Takes the changing code from a member's phone,
     * or a printed one (check-in link or bare token) where that is allowed.
     */
    public function recordStationScan(string $code, bool $allowFixedCodes): CheckInResult
    {
        if (! $this->isEnabled()) {
            return new CheckInResult('error', __('app.checkin.disabled'), 503);
        }

        if ($this->codes->isLiveCode($code)) {
            ['member' => $member, 'problem' => $problem] = $this->codes->redeem($code);

            if ($problem !== null || $member === null) {
                return new CheckInResult('error', __('app.checkin.code_'.($problem ?? 'invalid')), 422, $member);
            }

            return $this->recordKioskScan($member);
        }

        $token = Str::of($code)->rtrim('/')->afterLast('/')->value();
        $member = $token === '' ? null : Member::where('checkin_token', $token)->first();

        if (! $member) {
            return new CheckInResult('error', __('app.checkin.code_invalid'), 404);
        }

        if (! $allowFixedCodes) {
            return new CheckInResult('error', __('app.kiosk.fixed_code'), 422, $member);
        }

        return $this->recordKioskScan($member);
    }

    /**
     * A scan at the self-service screen: the first one records the entry, the
     * next one the exit.
     */
    public function recordKioskScan(Member $member): CheckInResult
    {
        $open = $this->openSessionQuery($member->id)->latest('checked_in_at')->first();

        if (! $open) {
            return $this->recordEntry($member);
        }

        if ($open->checked_in_at->lt(now()->subHours(self::STALE_SESSION_HOURS))) {
            $hours = (int) data_get(Helpers::getSettings(), 'checkin.auto_checkout_after_hours', 3);
            $this->openSessionQuery($member->id)->update([
                'checked_out_at' => $open->checked_in_at->copy()->addHours($hours),
            ]);

            return $this->recordEntry($member);
        }

        $exitAllowed = (bool) data_get(Helpers::getSettings(), 'checkin.kiosk_checkout', true);

        if (! $exitAllowed || $open->checked_in_at->gt(now()->subMinutes(self::KIOSK_PAUSE_MINUTES))) {
            return new CheckInResult(
                'already_present',
                __('app.checkin.already_present', ['name' => $member->name]),
                422,
                $member,
            );
        }

        $open->update(['checked_out_at' => now()]);
        RateLimiter::hit("checkin:{$member->id}", self::KIOSK_PAUSE_MINUTES * 60);

        return new CheckInResult(
            'checkout',
            __('app.checkin.checkout_success', ['name' => $member->name]),
            200,
            $member,
            checkIn: $open,
        );
    }

    /**
     * Record a front-desk check-in, or return null if the member is already present.
     */
    public function createManualCheckIn(int $memberId): ?CheckIn
    {
        if ($this->hasOpenSession($memberId)) {
            return null;
        }

        return CheckIn::create([
            'member_id' => $memberId,
            'subscription_id' => $this->activeSubscriptionFor($memberId)?->id,
            'checked_in_at' => now(),
            'method' => 'manual',
        ]);
    }

    /**
     * The member's currently valid subscription, if any.
     */
    public function activeSubscriptionFor(int $memberId, ?Carbon $now = null): ?Subscription
    {
        $today = ($now ?? Carbon::now(AppConfig::timezone()))->toDateString();

        return Subscription::query()
            ->where('member_id', $memberId)
            ->whereDate('start_date', '<=', $today)
            ->whereDate('end_date', '>=', $today)
            ->whereNotIn('status', self::NO_ENTRY_STATUSES)
            ->latest('end_date')
            ->first();
    }

    private function latestSubscriptionFor(int $memberId): ?Subscription
    {
        return Subscription::query()
            ->where('member_id', $memberId)
            ->whereNotIn('status', self::NO_ENTRY_STATUSES)
            ->latest('end_date')
            ->first();
    }

    /**
     * Whether the member already consumed the single grace entry for the
     * current expiry period (i.e. after the latest subscription ended).
     */
    private function graceEntryUsedSince(int $memberId, Carbon $expiredOn): bool
    {
        return CheckIn::query()
            ->where('member_id', $memberId)
            ->where('status', CheckInStatus::GraceEntry)
            ->where('checked_in_at', '>', $expiredOn->copy()->endOfDay())
            ->exists();
    }

    private function storeEntry(Member $member, ?Subscription $subscription, Carbon $now, CheckInStatus $status): CheckIn
    {
        return CheckIn::create([
            'member_id' => $member->id,
            'subscription_id' => $subscription?->id,
            'checked_in_at' => $now,
            'status' => $status,
            'method' => 'qr',
        ]);
    }

    /**
     * Log a denied attempt for the audit trail; blocked rows never count as
     * presence and are excluded from every presence query.
     */
    private function storeDenied(Member $member, Carbon $now, string $reason): CheckIn
    {
        return CheckIn::create([
            'member_id' => $member->id,
            'subscription_id' => null,
            'checked_in_at' => $now,
            'checked_out_at' => $now,
            'status' => CheckInStatus::Blocked,
            'denied_reason' => $reason,
            'method' => 'qr',
        ]);
    }

    /**
     * Minutes to keep a checked-out member visible on "Present now".
     */
    public function presentNowGraceMinutes(): int
    {
        $minutes = (int) data_get(
            Helpers::getSettings(),
            'checkin.present_now_grace_minutes',
            self::DEFAULT_PRESENT_NOW_GRACE_MINUTES,
        );

        return max(0, min($minutes, self::MAX_PRESENT_NOW_GRACE_MINUTES));
    }

    /**
     * @return Builder<CheckIn>
     */
    public function openSessionQuery(int $memberId): Builder
    {
        return CheckIn::query()
            ->where('member_id', $memberId)
            ->where('status', '!=', CheckInStatus::Blocked)
            ->whereNull('checked_out_at');
    }

    public function hasOpenSession(int $memberId): bool
    {
        return $this->openSessionQuery($memberId)->exists();
    }

    /**
     * Members considered present today: no checkout, or checked out within the grace window.
     *
     * @return Builder<CheckIn>
     */
    public function presentNowQuery(): Builder
    {
        $timezone = AppConfig::timezone();
        $now = CarbonImmutable::now($timezone);
        $graceCutoff = $now
            ->subMinutes($this->presentNowGraceMinutes())
            ->toDateTimeString();

        return CheckIn::query()
            ->with('member')
            ->where('status', '!=', CheckInStatus::Blocked)
            ->whereBetween('checked_in_at', [$now->startOfDay(), $now->endOfDay()])
            ->where(function (Builder $query) use ($graceCutoff): void {
                $query
                    ->whereNull('checked_out_at')
                    ->orWhere('checked_out_at', '>=', $graceCutoff);
            })
            ->latest('checked_in_at');
    }

    public function todayCheckInCount(): int
    {
        $now = CarbonImmutable::now(AppConfig::timezone());

        return CheckIn::query()
            ->where('status', '!=', CheckInStatus::Blocked)
            ->whereBetween('checked_in_at', [$now->startOfDay(), $now->endOfDay()])
            ->count();
    }
}
