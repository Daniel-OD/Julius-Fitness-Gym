<?php

namespace App\Models;

use App\Enums\Status;
use App\Models\Concerns\KeepsInvoices;
use App\Observers\SubscriptionObserver;
use Database\Factories\SubscriptionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $renewed_from_subscription_id
 * @property int $member_id
 * @property int $plan_id
 * @property Carbon $start_date
 * @property Carbon $end_date
 * @property Status|null $status
 * @property string $type official|internal
 * @property string|null $internal_note
 * @property bool $is_free
 * @property string|null $free_reason
 * @property string|null $free_value
 * @property int|null $free_granted_by
 * @property Carbon|null $free_granted_at
 */
#[ObservedBy(SubscriptionObserver::class)]
#[Fillable([
    'renewed_from_subscription_id',
    'member_id',
    'plan_id',
    'start_date',
    'end_date',
    'status',
    'type',
    'internal_note',
    'is_free',
    'free_reason',
])]
class Subscription extends Model
{
    /** @use HasFactory<SubscriptionFactory> */
    use HasFactory, SoftDeletes;

    use KeepsInvoices;

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'status' => Status::class,
        'is_free' => 'boolean',
        'free_value' => 'decimal:2',
        'free_granted_at' => 'datetime',
    ];

    /**
     * Who gave a free subscription, when and what it was worth is recorded here,
     * never taken from a form, so it can be trusted later.
     */
    #[\Override]
    protected static function booted(): void
    {
        static::creating(function (self $subscription): void {
            if (! $subscription->is_free) {
                $subscription->free_reason = null;

                return;
            }

            $subscription->free_value = number_format((float) $subscription->plan?->amount, 2, '.', '');
            $subscription->free_granted_by = auth()->id();
            $subscription->free_granted_at = now();
        });
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function freeGrantedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'free_granted_by');
    }

    /**
     * @return HasMany<Invoice, $this>
     */
    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    /**
     * @return BelongsTo<Subscription, $this>
     */
    public function renewedFrom(): BelongsTo
    {
        return $this->belongsTo(self::class, 'renewed_from_subscription_id');
    }

    /**
     * @return HasMany<Subscription, $this>
     */
    public function renewals(): HasMany
    {
        return $this->hasMany(self::class, 'renewed_from_subscription_id');
    }

    /**
     * @return BelongsTo<Member, $this>
     */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /**
     * @return BelongsTo<Plan, $this>
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    /**
     * @return HasMany<CheckIn, $this>
     */
    public function checkIns(): HasMany
    {
        return $this->hasMany(CheckIn::class);
    }

    public function isOfficial(): bool
    {
        return $this->type === 'official';
    }

    /**
     * @param  Builder<Subscription>  $query
     * @return Builder<Subscription>
     */
    public function scopeWithoutInvoices(Builder $query): Builder
    {
        // A free subscription has no invoice on purpose and is worth no income.
        return $query->whereDoesntHave('invoices')->where('is_free', false);
    }

    /**
     * @return Builder<Invoice>
     */
    protected function keptInvoices(): Builder
    {
        return Invoice::withTrashed()->where('subscription_id', $this->id);
    }
}
