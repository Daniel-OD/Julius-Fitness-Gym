<?php

namespace App\Services\Members;

use App\Models\Member;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * A privacy (GDPR) erasure request. Without invoices the member is deleted for good.
 * With invoices, accounting law makes them stay, with the name on them; everything
 * else about the person goes.
 */
class MemberPersonalData
{
    public function erase(Member $member): void
    {
        $photo = $member->getRawOriginal('photo');

        DB::transaction(function () use ($member): void {
            $this->deleteClientAccount($member);

            if (! $member->hasInvoices()) {
                $member->forceDelete();

                return;
            }

            if (! $member->trashed()) {
                $member->delete();
            }

            Member::withTrashed()->whereKey($member->id)->update([
                ...array_fill_keys([
                    'photo', 'email', 'email_verified_at', 'password', 'remember_token', 'checkin_token',
                    'contact', 'emergency_contact', 'health_issue', 'gender', 'dob', 'address',
                    'country', 'state', 'city', 'pincode', 'source', 'goal', 'user_id', 'deletion_requested_at',
                ], null),
                'status' => 'inactive',
            ]);
        });

        if (filled($photo)) {
            Storage::disk('member_photos')->delete((string) $photo);
        }
    }

    /**
     * A client portal login holds the same name, email and phone. Staff accounts stay.
     */
    private function deleteClientAccount(Member $member): void
    {
        $user = $member->user;

        if ($user !== null && $user->getRoleNames()->all() === ['client']) {
            $user->forceDelete();
        }
    }
}
