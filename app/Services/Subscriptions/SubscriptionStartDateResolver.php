<?php

namespace App\Services\Subscriptions;

use App\Models\Subscription;
use App\Services\Members\MemberStatusSyncService;
use App\Support\AppConfig;
use Carbon\CarbonImmutable;

/**
 * Decides when a newly bought or renewed subscription may start, so that it
 * never overlaps time the member is already covered for.
 */
final class SubscriptionStartDateResolver
{
    /**
     * Last day covered by the member's running or already scheduled
     * subscriptions. Unpaid, cancelled and superseded ones cover nothing.
     */
    public function coveredUntil(int $memberId): ?CarbonImmutable
    {
        $latest = Subscription::query()
            ->where('member_id', $memberId)
            ->whereDate('end_date', '>=', CarbonImmutable::today(AppConfig::timezone())->toDateString())
            ->whereNotIn('status', MemberStatusSyncService::NON_QUALIFYING_STATUSES)
            ->orderByDesc('end_date')
            ->first();

        return $latest === null
            ? null
            : CarbonImmutable::parse($latest->end_date->toDateString(), AppConfig::timezone());
    }

    /**
     * The requested start date, pushed to the day after the current coverage
     * ends when it would otherwise fall inside it.
     */
    public function resolve(int $memberId, string $requestedStartDate): string
    {
        $requested = CarbonImmutable::parse($requestedStartDate)->toDateString();
        $earliest = $this->coveredUntil($memberId)?->addDay()->toDateString();

        return $earliest !== null && $earliest > $requested ? $earliest : $requested;
    }
}
