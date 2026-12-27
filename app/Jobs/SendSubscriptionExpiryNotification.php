<?php

namespace App\Jobs;

use App\Enums\Status;
use App\Models\Subscription;
use App\Models\User;
use App\Notifications\SubscriptionExpiryNotification;
use App\Services\Subscriptions\SubscriptionExpiringEmailService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Send the in-app notification for a subscription approaching expiry and
 * queue the member email when reminders are switched on.
 *
 * Triggered by SubscriptionExpiryNotifications command.
 */
class SendSubscriptionExpiryNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /** @var list<int> */
    private const array MEMBER_EMAIL_DAYS = [7, 3];

    public function __construct(
        public readonly int $subscriptionId,
        public readonly int $daysLeft,
    ) {}

    public function handle(SubscriptionExpiringEmailService $emails): void
    {
        $subscription = Subscription::with(['member', 'plan'])->find($this->subscriptionId);

        if (! $subscription) {
            return;
        }

        // In-app notification → all admin users
        $users = User::all();
        if ($users->isNotEmpty()) {
            $users->each->notify(new SubscriptionExpiryNotification($subscription, $this->daysLeft));
        }

        // Email → member, 7 and 3 days before, only if switched on in settings.
        $member = $subscription->member;

        if (
            $member !== null
            && in_array($this->daysLeft, self::MEMBER_EMAIL_DAYS, true)
            && in_array($subscription->status?->value, [Status::Ongoing->value, Status::Expiring->value], true)
            && $emails->automaticRemindersEnabled()
        ) {
            SendSubscriptionExpiringEmail::dispatch($member, $subscription, $this->daysLeft);
        }
    }
}
