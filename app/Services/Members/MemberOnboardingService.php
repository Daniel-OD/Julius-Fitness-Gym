<?php

namespace App\Services\Members;

use App\Helpers\Helpers;
use App\Models\Enquiry;
use App\Models\Invoice;
use App\Models\Member;
use App\Models\Plan;
use App\Models\Subscription;
use App\Services\Email\MemberPortalEmailService;
use App\Support\AppConfig;
use App\Support\Billing\PaymentMethod;
use App\Support\Data;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class MemberOnboardingService
{
    public function __construct(
        private MemberStatusSyncService $statusSync,
        private MemberPortalEmailService $portalEmail,
    ) {}

    /**
     * Create a member directly (no source enquiry), with a subscription and
     * invoice when a plan was picked.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Member
    {
        return $this->createMemberWithSubscription($data);
    }

    /**
     * Create a member, subscription and invoice from wizard form data and
     * update the source enquiry to status 'member'.
     *
     * @param  array<string, mixed>  $data
     */
    public function createFromEnquiry(Enquiry $enquiry, array $data): Member
    {
        $member = $this->createMemberWithSubscription($data);

        $enquiry->update(['status' => 'member']);

        return $member;
    }

    /**
     * Core transaction: create Member → Subscription → Invoice.
     *
     * Member status is intentionally left to SubscriptionObserver —
     * it calls MemberStatusSyncService after every Subscription save.
     * Invoice totals (tax, total_amount, due_amount) are computed by
     * Invoice::boot()::saving() via InvoiceCalculator.
     *
     * @param  array<string, mixed>  $data
     */
    private function createMemberWithSubscription(array $data): Member
    {
        $member = DB::transaction(function () use ($data): Member {
            $member = Member::create([
                'photo' => Data::nullableString($data['photo'] ?? null),
                'name' => Data::string($data['name']),
                'email' => Data::nullableString($data['email'] ?? null),
                'contact' => Data::string($data['contact']),
                'dob' => $data['dob'] ?? null,
                'gender' => Data::nullableString($data['gender'] ?? null),
                'address' => Data::nullableString($data['address'] ?? null),
                'country' => Data::nullableString($data['country'] ?? null),
                'state' => Data::nullableString($data['state'] ?? null),
                'city' => Data::nullableString($data['city'] ?? null),
                'pincode' => Data::nullableString($data['pincode'] ?? null),
                'source' => Data::nullableString($data['source'] ?? null),
                'goal' => Data::nullableString($data['goal'] ?? null),
            ]);

            if (blank($data['plan_id'] ?? null)) {
                $this->statusSync->syncMember($member);

                return $member;
            }

            $today = Carbon::today(AppConfig::timezone());
            $planId = Data::int($data['plan_id']);
            $startDate = Carbon::parse(Data::string($data['start_date']))->toDateString();
            $endDate = Data::nullableString($data['end_date'] ?? null)
                ?: Helpers::calculateSubscriptionEndDate($startDate, $planId);

            $subscription = Subscription::create([
                'member_id' => $member->id,
                'plan_id' => $planId,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'status' => Carbon::parse($startDate)->gt($today) ? 'upcoming' : 'ongoing',
                'is_free' => (bool) ($data['is_free'] ?? false),
                'free_reason' => Data::nullableString($data['free_reason'] ?? null),
            ]);

            if ($subscription->is_free) {
                return $member;
            }

            $plan = Plan::findOrFail($planId);
            $paymentMethod = Data::nullableString($data['payment_method'] ?? null);
            $paidAmount = PaymentMethod::isOnline($paymentMethod)
                ? 0.0
                : max(Data::float($data['paid_amount'] ?? 0), 0.0);

            $invoiceDate = Carbon::parse(Data::string($data['invoice_date']))->toDateString();
            $invoiceDueDate = Carbon::parse(
                Data::string($data['invoice_due_date'] ?? $invoiceDate)
            )->toDateString();

            Invoice::create([
                'subscription_id' => $subscription->id,
                'number' => Data::nullableString($data['invoice_number'] ?? null) ?: null,
                'date' => $invoiceDate,
                'due_date' => $invoiceDueDate,
                'payment_method' => $paymentMethod,
                'discount' => Data::int($data['discount'] ?? 0) ?: null,
                'discount_amount' => max(Data::float($data['discount_amount'] ?? 0), 0.0) ?: null,
                'discount_note' => Data::nullableString($data['discount_note'] ?? null),
                'paid_amount' => $paidAmount,
                'subscription_fee' => round((float) $plan->amount, 2),
                'status' => 'issued',
            ]);

            return $member;
        });

        $this->portalEmail->inviteNewMember($member);

        return $member;
    }
}
