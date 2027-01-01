<?php

namespace App\Services\Members;

use App\Models\CheckIn;
use App\Models\Enquiry;
use App\Models\Invoice;
use App\Models\InvoiceTransaction;
use App\Models\Member;
use App\Models\Subscription;
use Illuminate\Support\Facades\Storage;

/**
 * Everything the gym holds about one member, for the GDPR right of access and portability.
 */
class MemberDataExport
{
    /**
     * @return array<string, mixed>
     */
    public function build(Member $member): array
    {
        $subscriptions = Subscription::withTrashed()
            ->with(['plan', 'invoices' => fn ($query) => $query->withTrashed()->with('transactions')])
            ->where('member_id', $member->id)
            ->get();

        return [
            'profil' => [
                ...$member->only([
                    'code', 'name', 'email', 'contact', 'emergency_contact', 'gender',
                    'address', 'country', 'state', 'city', 'pincode', 'source', 'goal',
                ]),
                'status' => $member->status?->value,
                'dob' => $member->dob?->toDateString(),
                'created_at' => $member->created_at?->toDateTimeString(),
                'email_verified_at' => $member->email_verified_at?->toDateTimeString(),
                'privacy_accepted_at' => $member->privacy_accepted_at?->toDateTimeString(),
                'deletion_requested_at' => $member->deletion_requested_at?->toDateTimeString(),
                // No longer collected, but shown while an older record still holds it.
                ...array_filter(['health_issue' => $member->health_issue]),
            ],
            'poza' => $this->photo($member),
            'abonamente' => $subscriptions->map(fn (Subscription $subscription): array => [
                'plan' => $subscription->plan?->name,
                'start_date' => $subscription->start_date?->toDateString(),
                'end_date' => $subscription->end_date?->toDateString(),
                'status' => $subscription->status?->value,
                'note' => $subscription->internal_note,
                'facturi' => $subscription->invoices->map(fn (Invoice $invoice): array => [
                    'number' => $invoice->number,
                    'date' => $invoice->date?->toDateString(),
                    'total_amount' => $invoice->total_amount,
                    'paid_amount' => $invoice->paid_amount,
                    'status' => $invoice->status?->value,
                    'plati' => $invoice->transactions->map(fn (InvoiceTransaction $transaction): array => [
                        'type' => $transaction->type,
                        'amount' => $transaction->amount,
                        'payment_method' => $transaction->payment_method,
                        'occurred_at' => (string) $transaction->occurred_at,
                    ])->all(),
                ])->all(),
            ])->all(),
            'intrari_in_sala' => CheckIn::withTrashed()
                ->where('member_id', $member->id)
                ->orderBy('checked_in_at')
                ->get()
                ->map(fn (CheckIn $checkIn): array => [
                    'checked_in_at' => (string) $checkIn->checked_in_at,
                    'checked_out_at' => $checkIn->checked_out_at?->toDateTimeString(),
                    'status' => $checkIn->status?->value,
                    'note' => $checkIn->note,
                ])->all(),
            'cereri_de_informatii' => $this->enquiries($member),
        ];
    }

    /**
     * @return array{file: string, content_base64: string}|null
     */
    private function photo(Member $member): ?array
    {
        $path = $member->getRawOriginal('photo');

        if (blank($path) || ! Storage::disk('member_photos')->exists((string) $path)) {
            return null;
        }

        return [
            'file' => basename((string) $path),
            'content_base64' => base64_encode((string) Storage::disk('member_photos')->get((string) $path)),
        ];
    }

    /**
     * Matched by email, so only for an address the member has proved is theirs.
     *
     * @return list<array<string, mixed>>
     */
    private function enquiries(Member $member): array
    {
        if (blank($member->email) || ! $member->hasVerifiedEmail()) {
            return [];
        }

        return Enquiry::withTrashed()
            ->where('email', $member->email)
            ->get()
            ->map(fn (Enquiry $enquiry): array => $enquiry->only([
                'name', 'email', 'contact', 'date', 'gender', 'dob', 'address', 'country',
                'state', 'city', 'pincode', 'interested_in', 'source', 'goal', 'start_by',
            ]))
            ->values()
            ->all();
    }
}
