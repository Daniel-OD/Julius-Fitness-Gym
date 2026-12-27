<?php

namespace App\Models;

use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Something sold at the desk: packaged goods with a barcode and a stock count,
 * or drinks prepared at the gym, which have neither.
 */
#[Fillable(['name', 'barcode', 'price', 'made_in_house', 'stock'])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory, SoftDeletes;

    /** At this many pieces or fewer the product counts as running out. */
    public const LOW_STOCK = 3;

    protected $attributes = [
        'made_in_house' => false,
        'stock' => 0,
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'made_in_house' => 'boolean',
        'stock' => 'integer',
    ];

    /**
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    public function scopeRunningOut(Builder $query): Builder
    {
        return $query->where('made_in_house', false)->where('stock', '<=', self::LOW_STOCK);
    }

    public function isRunningOut(): bool
    {
        return ! $this->made_in_house && $this->stock <= self::LOW_STOCK;
    }
}
