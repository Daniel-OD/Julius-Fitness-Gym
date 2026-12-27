<?php

namespace App\Models;

use App\Support\AppConfig;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One payment at the desk for products. Kept apart from invoices and subscriptions;
 * the fiscal receipt is issued by the cash register. A mistake is cancelled, not deleted.
 */
#[Fillable(['total', 'payment_method', 'created_by', 'cancelled_at'])]
class ProductSale extends Model
{
    protected $casts = [
        'total' => 'decimal:2',
        'cancelled_at' => 'datetime',
    ];

    /**
     * @return HasMany<ProductSaleItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(ProductSaleItem::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Sales of the current day in the gym's timezone, without the cancelled ones.
     *
     * @param  Builder<ProductSale>  $query
     * @return Builder<ProductSale>
     */
    public function scopeToday(Builder $query): Builder
    {
        $today = CarbonImmutable::today(AppConfig::timezone());

        return $query
            ->whereNull('cancelled_at')
            ->whereBetween('created_at', [
                $today->startOfDay()->setTimezone(config('app.timezone')),
                $today->endOfDay()->setTimezone(config('app.timezone')),
            ]);
    }
}
