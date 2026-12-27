<?php

namespace App\Services\Members;

use App\Models\Member;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * A privacy (GDPR) erasure request from a member who has invoices. Accounting law
 * makes the invoices stay, with the name on them; everything else about the person goes.
 */
class MemberPersonalData
{
    public function erase(Member $member): void
    {
        $photo = $member->getRawOriginal('photo');

        DB::transaction(function () use ($member): void {
            if (! $member->trashed()) {
                $member->delete();
            }

            Member::withTrashed()->whereKey($member->id)->update([
                ...array_fill_keys([
                    'photo', 'email', 'email_verified_at', 'password', 'remember_token', 'checkin_token',
                    'contact', 'emergency_contact', 'health_issue', 'gender', 'dob', 'address',
                    'country', 'state', 'city', 'pincode', 'source', 'goal', 'user_id',
                ], null),
                'status' => 'inactive',
            ]);
        });

        if (filled($photo)) {
            Storage::disk('member_photos')->delete((string) $photo);
        }
    }
}
