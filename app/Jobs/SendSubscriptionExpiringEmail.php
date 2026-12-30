<?php

namespace App\Jobs;

use App\Contracts\SettingsRepository;
use App\Mail\SubscriptionExpiringMail;
use App\Models\Member;
use App\Models\Subscription;
use App\Services\Subscriptions\SubscriptionExpiringEmailService;
use App\Support\AppConfig;
use App\Support\AppLocale;
use App\Support\Data;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * The only sender of the "your subscription is expiring" email to a member,
 * used by both the scheduled reminders and the admin actions.
 */
class SendSubscriptionExpiringEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(
        public readonly Member $member,
        public readonly Subscription $subscription,
        public readonly int $daysLeft,
    ) {}

    public function handle(SettingsRepository $settingsRepository, SubscriptionExpiringEmailService $emails): void
    {
        if (! $emails->emailsEnabled()) {
            return;
        }

        $memberEmail = Data::string($this->member->email);

        if (! filter_var($memberEmail, FILTER_VALIDATE_EMAIL)) {
            Log::info('Skipping subscription expiring email: member email missing.', [
                'member_id' => $this->member->id,
                'subscription_id' => $this->subscription->id,
            ]);

            return;
        }

        $this->subscription->loadMissing('plan');

        $settings = $settingsRepository->get();
        $locale = AppLocale::fromSettings($settings);
        $gymName = Data::string(data_get($settings, 'general.gym_name', AppConfig::string('app.name'))) ?: 'Julius Fitness Gym';
        $gymEmail = Data::string(data_get($settings, 'general.gym_email', ''));

        $subject = $this->daysLeft === 0
            ? __('app.emails.subscription_expired_subject', ['gym' => $gymName], $locale)
            : __('app.emails.subscription_expiring_subject', ['days' => $this->daysLeft, 'gym' => $gymName], $locale);

        $mailable = new SubscriptionExpiringMail(
            subscription: $this->subscription,
            subjectLine: Data::string($subject),
            gymName: $gymName,
            gymEmail: $gymEmail,
            gymContact: Data::string(data_get($settings, 'general.gym_contact', '')),
            memberName: Data::string($this->member->name),
            daysLeft: $this->daysLeft,
        );

        if (filled($gymEmail)) {
            $mailable->replyTo($gymEmail, $gymName);
        }

        Mail::to($memberEmail)->send($mailable->locale($locale));
    }
}
