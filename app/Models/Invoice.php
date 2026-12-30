<?php

namespace App\Models;

use App\Enums\Status;
use App\Helpers\Helpers;
use App\Services\Invoices\InvoiceIssuer;
use App\Services\Subscriptions\PendingSubscriptionActivator;
use App\Support\AppConfig;
use App\Support\Billing\InvoiceCalculator;
use Carbon\Carbon;
use Database\Factories\InvoiceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'number',
    'subscription_id',
    'date',
    'due_date',
    'payment_method',
    'status',
    'visibility',
    'tax',
    'discount',
    'discount_amount',
    'discount_note',
    'paid_amount',
    'total_amount',
    'due_amount',
    'subscription_fee',
    'cancel_reason',
])]
/**
 * @property int $id
 * @property string|null $number
 * @property int|null $subscription_id
 * @property Carbon|null $date
 * @property Carbon|null $due_date
 * @property string|null $payment_method
 * @property Status|null $status
 * @property float|null $tax
 * @property float|null $discount_amount
 * @property string|null $discount_note
 * @property float|null $paid_amount
 * @property float|null $total_amount
 * @property float|null $due_amount
 * @property float|null $subscription_fee
 * @property string|null $cancel_reason
 * @property int|null $cancelled_by
 * @property Carbon|null $cancelled_at
 * @property Carbon|null $issued_at
 */
class Invoice extends Model
{
    /** @use HasFactory<InvoiceFactory> */
    use HasFactory, SoftDeletes;

    /**
     * Mirrors the database default, so the status is readable right after an invoice is created without one.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'issued',
    ];

    protected $casts = [
        'date' => 'date',
        'due_date' => 'date',
        'status' => Status::class,
        'cancelled_at' => 'datetime',
        'issued_at' => 'datetime',
    ];

    /**
     * @return BelongsTo<Subscription, $this>
     */
    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    /**
     * @return HasMany<InvoiceTransaction, $this>
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(InvoiceTransaction::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by')->withTrashed();
    }

    public function getDisplayStatusLabel(): string
    {
        return $this->status->getLabel();
    }

    /**
     * Whether this record is a real invoice, with a document that can be shown and sent.
     */
    public function isIssued(): bool
    {
        return $this->issued_at !== null;
    }

    public function syncFromTransactions(): void
    {
        $paymentsTotal = (float) $this->transactions()->where('type', 'payment')->sum('amount');
        $refundsTotal = (float) $this->transactions()->where('type', 'refund')->sum('amount');

        $paymentsTotal = max($paymentsTotal, 0);
        $refundsTotal = min(max($refundsTotal, 0), $paymentsTotal);

        $total = max((float) ($this->total_amount ?? 0), 0);
        $netPaid = min(max($paymentsTotal - $refundsTotal, 0), $total);

        $status = $this->status->value;
        $due = max($total - $netPaid, 0);

        if ($status === 'cancelled') {
            $due = 0;
        } elseif ($refundsTotal > 0) {
            $status = 'refund';
            $due = 0;
        } elseif ($due <= 0 && $netPaid > 0) {
            $status = 'paid';
            $due = 0;
        } elseif ($netPaid > 0) {
            $status = 'partial';
        } else {
            $status = 'issued';
        }

        $isDueOver = $due > 0
            && $this->due_date
            && Carbon::parse($this->due_date)->lt(Carbon::today(AppConfig::timezone()));

        if ($isDueOver) {
            $status = 'overdue';
        }

        $this->newQuery()
            ->whereKey($this->getKey())
            ->update([
                'paid_amount' => $netPaid,
                'due_amount' => $due,
                'status' => $status,
            ]);

        $this->refresh();

        app(PendingSubscriptionActivator::class)->activateIfSettled($this);
        app(InvoiceIssuer::class)->issueIfPaidOnline($this);
    }

    #[\Override]
    protected static function boot(): void
    {
        parent::boot();

        // Invoices are cancelled, never erased: the accounting trail has to stay whole.
        static::forceDeleting(fn (): bool => false);

        static::saving(function (self $invoice): void {
            // A cancellation is final, and who and when are never taken from a form.
            if ($invoice->getRawOriginal('status') === 'cancelled') {
                $invoice->status = Status::Cancelled;
            } elseif ($invoice->status->value === 'cancelled') {
                $invoice->cancelled_by = auth()->id();
                $invoice->cancelled_at = now();
            }
        });

        static::saving(function (self $invoice): void {
            if (! $invoice->number) {
                $invoice->number = Helpers::generateLastNumber('invoice', Invoice::class, $invoice->date);
            }
            // An issued invoice is numbered in its own series, which must not move this counter.
            if (! $invoice->isIssued()) {
                Helpers::updateLastNumber('invoice', $invoice->number, $invoice->date);
            }

            $taxRate = Helpers::getTaxRate() ?: 0;
            $summary = InvoiceCalculator::summary(
                fee: (float) ($invoice->subscription_fee ?? 0),
                taxRatePercent: $taxRate,
                discountAmount: (float) ($invoice->discount_amount ?? 0),
                paidAmount: (float) ($invoice->paid_amount ?? 0),
            );

            $invoice->subscription_fee = $summary['fee'];
            $invoice->discount_amount = $summary['discount_amount'];
            $invoice->tax = $summary['tax'];
            $invoice->total_amount = $summary['total'];
            $invoice->paid_amount = $summary['paid'];
        });

        static::created(function (self $invoice): void {
            $paid = min(max((float) ($invoice->paid_amount ?? 0), 0), (float) ($invoice->total_amount ?? 0));

            if ($paid > 0) {
                $transaction = new InvoiceTransaction([
                    'type' => 'payment',
                    'amount' => $paid,
                    'occurred_at' => now()->timezone(AppConfig::timezone()),
                    'payment_method' => $invoice->payment_method,
                    'note' => 'Initial payment',
                    'created_by' => auth()->id(),
                ]);

                $transaction->invoice()->associate($invoice);
                $transaction->saveQuietly();
            }

            $invoice->syncFromTransactions();
        });

        static::updated(function (self $invoice): void {
            $invoice->syncFromTransactions();
        });
    }
}
