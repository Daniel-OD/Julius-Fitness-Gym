<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * The cash of one day, checked against the drawer and the register's Z report.
 * Never edited or deleted: a correction is a new row for the same date.
 *
 * @property Carbon $date
 */
#[Fillable(['date', 'expected_cash', 'expected_card', 'expected_other', 'opening_cash', 'counted_cash', 'z_total', 'note', 'created_by'])]
class DayClosing extends Model
{
    protected $casts = [
        'date' => 'date',
        'expected_cash' => 'float',
        'expected_card' => 'float',
        'expected_other' => 'float',
        'opening_cash' => 'float',
        'counted_cash' => 'float',
        'z_total' => 'float',
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Money in the drawer minus what should be there.
     */
    public function cashDifference(): float
    {
        return round($this->counted_cash - $this->opening_cash - $this->expected_cash, 2);
    }

    /**
     * The Z report minus the cash and card payments recorded here.
     */
    public function zDifference(): float
    {
        return round($this->z_total - $this->expected_cash - $this->expected_card, 2);
    }

    #[\Override]
    protected static function booted(): void
    {
        static::updating(fn (): bool => false);
        static::deleting(fn (): bool => false);
    }
}
