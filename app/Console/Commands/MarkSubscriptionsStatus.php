<?php

namespace App\Console\Commands;

use App\Enums\Status;
use App\Helpers\Helpers;
use App\Models\Subscription;
use App\Services\Members\MemberStatusSyncService;
use App\Support\AppConfig;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

#[Description('Mark subscriptions as expiring or expired and sync member statuses')]
#[Signature('gym:subscriptions
                            {--mark-expired : Mark expired subscriptions}
                            {--mark-expiring : Mark subscriptions expiring within the configured window}')]
class MarkSubscriptionsStatus extends Command
{
    public function handle(MemberStatusSyncService $memberStatusSync): int
    {
        $timezone = AppConfig::timezone();
        $today = Carbon::today($timezone);
        $expiringDays = Helpers::getSubscriptionExpiringDays();
        $expiringThreshold = $today->copy()->addDays($expiringDays);

        $summary = [];
        $runExpiredOnly = (bool) $this->option('mark-expired');
        $runExpiringOnly = (bool) $this->option('mark-expiring');
        $runAll = ! $runExpiredOnly && ! $runExpiringOnly;

        if ($runAll || $runExpiredOnly) {
            $expiredCount = $this->dateDrivenSubscriptions()
                ->whereDate('end_date', '<', $today)
                ->whereNotIn('status', ['expired', 'renewed'])
                ->whereDoesntHave('renewals')
                ->update(['status' => 'expired']);

            if ($expiredCount > 0) {
                $summary[] = "{$expiredCount} expired";
            }

            $renewedCount = $this->dateDrivenSubscriptions()
                ->whereDate('end_date', '<', $today)
                ->where('status', '!=', 'renewed')
                ->whereHas('renewals')
                ->update(['status' => 'renewed']);

            if ($renewedCount > 0) {
                $summary[] = "{$renewedCount} renewed";
            }
        }

        if ($runAll) {
            $upcomingCount = $this->dateDrivenSubscriptions()
                ->whereDate('start_date', '>', $today)
                ->whereNotIn('status', ['renewed', 'upcoming'])
                ->update(['status' => 'upcoming']);

            if ($upcomingCount > 0) {
                $summary[] = "{$upcomingCount} upcoming";
            }
        }

        if ($runAll || $runExpiringOnly) {
            $expiringCount = $this->dateDrivenSubscriptions()
                ->whereDate('start_date', '<=', $today)
                ->whereBetween('end_date', [$today->toDateString(), $expiringThreshold->toDateString()])
                ->whereNotIn('status', ['renewed', 'expiring', 'expired'])
                ->update(['status' => 'expiring']);

            if ($expiringCount > 0) {
                $summary[] = "{$expiringCount} expiring (≤ {$expiringDays} days)";
            }
        }

        if ($runAll) {
            $ongoingCount = $this->dateDrivenSubscriptions()
                ->whereDate('start_date', '<=', $today)
                ->whereDate('end_date', '>', $expiringThreshold)
                ->whereNotIn('status', ['ongoing', 'expired', 'renewed'])
                ->update(['status' => 'ongoing']);

            if ($ongoingCount > 0) {
                $summary[] = "{$ongoingCount} ongoing";
            }
        }

        // Runs regardless of which flags were passed: a partial run (e.g. --mark-expired
        // alone) still changes subscription status via a bulk update that bypasses model
        // events, so member status must be re-synced here rather than only on a full run.
        $memberSync = $memberStatusSync->syncAll();
        if ($memberSync['activated'] > 0) {
            $summary[] = "{$memberSync['activated']} members activated";
        }
        if ($memberSync['deactivated'] > 0) {
            $summary[] = "{$memberSync['deactivated']} members deactivated";
        }

        if (empty($summary)) {
            $this->info('No subscription statuses needed updating.');

            return self::SUCCESS;
        }

        foreach ($summary as $line) {
            $this->info("• {$line}");
        }

        return self::SUCCESS;
    }

    /**
     * Subscriptions whose status follows from their dates. Unpaid ones become
     * usable only through payment, and cancelled ones stay cancelled.
     *
     * @return Builder<Subscription>
     */
    private function dateDrivenSubscriptions(): Builder
    {
        return Subscription::query()
            ->whereNotIn('status', [Status::PendingPayment->value, Status::Cancelled->value]);
    }
}
