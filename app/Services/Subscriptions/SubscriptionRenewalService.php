<?php

namespace App\Services\Subscriptions;

use App\Helpers\Helpers;
use App\Models\Invoice;
use App\Models\Member;
use App\Models\Plan;
use App\Models\Subscription;
use App\Support\AppConfig;
use App\Support\Billing\PaymentMethod;
use App\Support\Data;
use Carbon\Carbon;

class SubscriptionRenewalService
{
    /**
     * @param  array{
     *   plan_id: int,
     *   start_date: string,
     *   end_date?: string|null,
     *   is_free?: bool,
     *   free_reason?: string|null,
     *   invoice?: array{
     *     number?: string|null,
     *     date?: string|null,
     *     due_date?: string|null,
     *     payment_method?: string|null,
     *     discount?: int|float|string|null,
     *     discount_amount?: float|int|string|null,
     *     discount_note?: string|null,
     *     paid_amount?: float|int|string|null,
     *   }
     * }  $data
     * @return array{subscription: Subscription, invoice: Invoice|null} No invoice for a free subscription.
     */
    public function renew(Subscription $record, array $data): array
    {
        /** @var array{subscription: Subscription, invoice: Invoice|null} $result */
        $result = Subscription::query()->getConnection()->transaction(function () use ($record, $data): array {
            $today = Carbon::today(AppConfig::timezone());

            $plan = Plan::findOrFail(Data::int($data['plan_id']));

            $startDate = Carbon::parse(Data::string($data['start_date']))->toDateString();
            $endDate = Data::string($data['end_date'] ?? null)
                ?: Helpers::calculateSubscriptionEndDate($startDate, Data::int($plan->id));
            $endDate = Carbon::parse($endDate)->toDateString();

            $status = Carbon::parse($startDate)->gt($today) ? 'upcoming' : 'ongoing';

            $newSubscription = Subscription::create([
                'renewed_from_subscription_id' => $record->id,
                'member_id' => $record->member_id,
                'plan_id' => $plan->id,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'status' => $status,
                'is_free' => $data['is_free'] ?? false,
                'free_reason' => $data['free_reason'] ?? null,
            ]);

            if ($record->end_date->lt($today)) {
                $record->update(['status' => 'renewed']);
            }

            $invoice = $newSubscription->is_free
                ? null
                : $this->issueInvoice($newSubscription, $plan, $data['invoice'] ?? [], $startDate);

            return [
                'subscription' => $newSubscription->refresh(),
                'invoice' => $invoice?->refresh(),
            ];
        });

        return $result;
    }

    /**
     * The first subscription of a member, with its invoice.
     *
     * @param  array<string, mixed>  $invoiceData
     */
    public function sellFirst(Member $member, int $planId, string $startDate, array $invoiceData): Invoice
    {
        return Subscription::query()->getConnection()->transaction(function () use ($member, $planId, $startDate, $invoiceData): Invoice {
            $plan = Plan::findOrFail($planId);
            $startDate = Carbon::parse($startDate)->toDateString();

            $subscription = Subscription::create([
                'member_id' => $member->id,
                'plan_id' => $plan->id,
                'start_date' => $startDate,
                'end_date' => Helpers::calculateSubscriptionEndDate($startDate, Data::int($plan->id)),
                'status' => Carbon::parse($startDate)->gt(Carbon::today(AppConfig::timezone())) ? 'upcoming' : 'ongoing',
            ]);

            return $this->issueInvoice($subscription, $plan, $invoiceData, $startDate)->refresh();
        });
    }

    /**
     * @param  array<string, mixed>  $invoiceData
     */
    private function issueInvoice(Subscription $subscription, Plan $plan, array $invoiceData, string $startDate): Invoice
    {
        $fee = round(Data::float($plan->amount), 2);

        $discountPct = max(Data::int($invoiceData['discount'] ?? 0), 0);
        $discountAmount = Data::float($invoiceData['discount_amount'] ?? 0);
        $discountAmount = min(max($discountAmount, 0), $fee);

        if ($discountPct > 0 && $discountAmount <= 0) {
            $discountAmount = Helpers::getDiscountAmount($discountPct, $fee);
        }

        $paymentMethod = Data::nullableString($invoiceData['payment_method'] ?? null);
        $paidAmount = max(Data::float($invoiceData['paid_amount'] ?? 0), 0);

        if (PaymentMethod::isOnline($paymentMethod)) {
            $paidAmount = 0;
        }

        $invoiceDate = Carbon::parse(Data::string($invoiceData['date'] ?? $startDate))->toDateString();
        $invoiceDueDate = Carbon::parse(Data::string($invoiceData['due_date'] ?? $invoiceDate))->toDateString();

        return Invoice::create([
            'number' => $invoiceData['number'] ?? null,
            'subscription_id' => $subscription->id,
            'date' => $invoiceDate,
            'due_date' => $invoiceDueDate,
            'payment_method' => $paymentMethod,
            'discount' => $discountPct ?: null,
            'discount_amount' => $discountAmount ?: null,
            'discount_note' => $invoiceData['discount_note'] ?? null,
            'paid_amount' => $paidAmount,
            'subscription_fee' => $fee,
            'status' => 'issued',
        ]);
    }
}
