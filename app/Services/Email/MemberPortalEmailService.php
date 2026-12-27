<?php

namespace App\Services\Email;

use App\Jobs\SendMemberPortalInvitation;
use App\Models\Member;

/**
 * Member portal email service.
 */
final class MemberPortalEmailService
{
    /**
     * Invite a member that staff just added, so they can set a password.
     * Members without an e-mail are left alone.
     */
    public function inviteNewMember(Member $member): void
    {
        if (filled($member->email) && blank($member->password)) {
            $this->queuePortalInvitation($member->id, (int) auth()->id() ?: null);
        }
    }

    /**
     * Queue a portal invitation email for a member.
     */
    public function queuePortalInvitation(int $memberId, ?int $actorId = null): void
    {
        SendMemberPortalInvitation::dispatch(
            memberId: $memberId,
            actorId: $actorId,
        )->afterCommit();
    }
}
