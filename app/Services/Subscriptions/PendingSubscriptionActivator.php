<?php

namespace App\Services\Subscriptions;

use App\Enums\Status;
use App\Helpers\Helpers;
use App\Models\Invoice;
use App\Support\AppConfig;
use Carbon\CarbonImmutable;

/**
 * Turns a subscription chosen online into a real one once nothing is owed on it.
 */
class PendingSubscriptionActivator
{
    public function activateIfSettled(Invoice $invoice): void
    {
        $status = $invoice->status;
        $nothingToPay = (float) $invoice->total_amount <= 0 && $status === Status::Issued;

        if ($status !== Status::Paid && ! $nothingToPay) {
            return;
        }

        $subscription = $invoice->subscription;

        if ($subscription === null || $subscription->status !== Status::PendingPayment) {
            return;
        }

        $today = CarbonImmutable::today(AppConfig::timezone());
        $start = $subscription->start_date->toDateString();
        $end = $subscription->end_date->toDateString();

        $subscription->update([
            'status' => match (true) {
                $end < $today->toDateString() => Status::Expired,
                $start > $today->toDateString() => Status::Upcoming,
                $end <= $today->addDays(Helpers::getSubscriptionExpiringDays())->toDateString() => Status::Expiring,
                default => Status::Ongoing,
            },
        ]);
    }
}
