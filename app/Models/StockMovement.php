<?php

namespace App\Models;

use App\Enums\StockMovementType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One line of the stock history. Written once: never edited or deleted.
 */
#[Fillable(['product_id', 'product_sale_id', 'type', 'quantity', 'stock_after', 'note', 'created_by'])]
class StockMovement extends Model
{
    public const UPDATED_AT = null;

    protected $casts = [
        'type' => StockMovementType::class,
        'quantity' => 'integer',
        'stock_after' => 'integer',
    ];

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
