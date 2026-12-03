<?php

namespace App\Services\Subscriptions;

use App\Enums\Status;
use App\Helpers\Helpers;
use App\Models\Subscription;
use App\Support\AppConfig;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Turns a subscription that was waiting for payment into a usable one.
 */
final class SubscriptionActivationService
{
    public function __construct(private readonly SubscriptionStartDateResolver $startDates) {}

    /**
     * Does nothing unless the subscription is still awaiting payment. When it is
     * paid after its planned start, the period moves forward and keeps its
     * length, so the member does not pay for days that have already passed.
     */
    public function activatePending(int $subscriptionId): void
    {
        DB::transaction(function () use ($subscriptionId): void {
            $subscription = Subscription::query()->whereKey($subscriptionId)->lockForUpdate()->first();

            if ($subscription === null || $subscription->status !== Status::PendingPayment) {
                return;
            }

            $timezone = AppConfig::timezone();
            $today = CarbonImmutable::today($timezone);
            $start = CarbonImmutable::parse($subscription->start_date->toDateString(), $timezone);
            $end = CarbonImmutable::parse($subscription->end_date->toDateString(), $timezone);

            if ($start->lessThan($today)) {
                $length = (int) $start->diffInDays($end);
                $start = CarbonImmutable::parse(
                    $this->startDates->resolve((int) $subscription->member_id, $today->toDateString()),
                    $timezone,
                );
                $end = $start->addDays($length);
            }

            $subscription->start_date = Carbon::parse($start->toDateString());
            $subscription->end_date = Carbon::parse($end->toDateString());
            $subscription->status = match (true) {
                $start->greaterThan($today) => Status::Upcoming,
                $end->lessThanOrEqualTo($today->addDays(Helpers::getSubscriptionExpiringDays())) => Status::Expiring,
                default => Status::Ongoing,
            };
            $subscription->save();
        });
    }
}
