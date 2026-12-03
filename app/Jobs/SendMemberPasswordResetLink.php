<?php

namespace App\Jobs;

use App\Contracts\SettingsRepository;
use App\Mail\MemberPasswordResetLinkMail;
use App\Models\Member;
use App\Services\Members\MemberPasswordResetLink;
use App\Support\AppConfig;
use App\Support\Data;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Send a member a link to reset their portal password.
 */
class SendMemberPasswordResetLink implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(public readonly int $memberId) {}

    public function handle(SettingsRepository $settingsRepository): void
    {
        $member = Member::query()->find($this->memberId);

        if (! $member instanceof Member) {
            return;
        }

        $memberEmail = Data::string($member->email);

        if (! filter_var($memberEmail, FILTER_VALIDATE_EMAIL)) {
            Log::info('Skipping password reset link: member email missing.', [
                'member_id' => $this->memberId,
            ]);

            return;
        }

        $settings = $settingsRepository->get();
        $gymName = Data::string(data_get($settings, 'general.gym_name', AppConfig::string('app.name')));
        $gymEmail = Data::string(data_get($settings, 'general.gym_email', ''));
        $gymContact = Data::string(data_get($settings, 'general.gym_contact', ''));
        $memberName = Data::string($member->name);

        $resetUrl = app(MemberPasswordResetLink::class)->for($member);

        $mailable = new MemberPasswordResetLinkMail(
            subjectLine: Data::string(__('app.emails.password_reset_link_subject', ['gym' => $gymName ?: 'Julius Fitness Gym'])),
            gymName: $gymName ?: 'Julius Fitness Gym',
            gymEmail: $gymEmail,
            gymContact: $gymContact,
            memberName: $memberName,
            resetUrl: $resetUrl,
        );

        if (filled($gymEmail)) {
            $mailable->replyTo($gymEmail, $gymName);
        }

        Mail::to($memberEmail)->send($mailable);
    }

    /**
     * Handle a job failure after all retries are exhausted.
     */
    public function failed(?Throwable $exception): void
    {
        Log::error('Failed to send member password reset link after all retries.', [
            'member_id' => $this->memberId,
            'exception' => $exception?->getMessage(),
        ]);
    }
}
