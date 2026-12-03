<?php

namespace App\Services\Subscriptions;

use App\Helpers\Helpers;
use App\Models\Invoice;
use App\Models\Member;
use App\Models\Plan;
use App\Models\Subscription;
use App\Services\Members\MemberStatusSyncService;
use App\Support\AppConfig;
use App\Support\Billing\PaymentMethod;
use App\Support\Data;
use Carbon\Carbon;

class SubscriptionRenewalService
{
    public function __construct(private readonly SubscriptionStartDateResolver $startDates) {}

    /**
     * Renew a subscription. While the member is still covered, the new one
     * starts the day after that coverage ends, whatever start date was asked
     * for, and keeps the requested length.
     *
     * @param  array{
     *   plan_id: int,
     *   start_date: string,
     *   end_date?: string|null,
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
     * @return array{subscription: Subscription, invoice: Invoice}
     */
    public function renew(Subscription $record, array $data): array
    {
        /** @var array{subscription: Subscription, invoice: Invoice} $result */
        $result = Subscription::query()->getConnection()->transaction(function () use ($record, $data): array {
            $today = Carbon::today(AppConfig::timezone());

            $plan = Plan::findOrFail(Data::int($data['plan_id']));

            // Serialise concurrent renewals for the same member.
            Member::query()->whereKey($record->member_id)->lockForUpdate()->first();

            $requestedStart = Carbon::parse(Data::string($data['start_date']))->toDateString();
            $startDate = $this->startDates->resolve($record->member_id, $requestedStart);
            $requestedEnd = Data::string($data['end_date'] ?? null);

            if ($requestedEnd === '') {
                $endDate = Helpers::calculateSubscriptionEndDate($startDate, Data::int($plan->id));
            } else {
                $shiftedDays = (int) Carbon::parse($requestedStart)->diffInDays(Carbon::parse($startDate));
                $endDate = Carbon::parse($requestedEnd)->addDays($shiftedDays)->toDateString();
            }

            $status = Carbon::parse($startDate)->gt($today) ? 'upcoming' : 'ongoing';

            $newSubscription = Subscription::create([
                'renewed_from_subscription_id' => $record->id,
                'member_id' => $record->member_id,
                'plan_id' => $plan->id,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'status' => $status,
            ]);

            // A subscription that is still running keeps granting access until its
            // end date; gym:subscriptions marks it renewed once that has passed.
            if (! $this->stillCovers($record, $today)) {
                $record->update(['status' => 'renewed']);
            }

            $invoiceData = $data['invoice'] ?? [];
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

            $invoiceDate = Carbon::parse(Data::string($invoiceData['date'] ?? $requestedStart))->toDateString();
            $invoiceDueDate = Carbon::parse(Data::string($invoiceData['due_date'] ?? $invoiceDate))->toDateString();

            $invoice = Invoice::create([
                'number' => $invoiceData['number'] ?? null,
                'subscription_id' => $newSubscription->id,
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

            return [
                'subscription' => $newSubscription->refresh(),
                'invoice' => $invoice->refresh(),
            ];
        });

        return $result;
    }

    private function stillCovers(Subscription $subscription, Carbon $today): bool
    {
        return $subscription->end_date->toDateString() >= $today->toDateString()
            && ! in_array($subscription->status?->value, MemberStatusSyncService::NON_QUALIFYING_STATUSES, true);
    }
}
