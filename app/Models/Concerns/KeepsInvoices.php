<?php

namespace App\Models\Concerns;

use App\Models\Invoice;
use Illuminate\Database\Eloquent\Builder;

/**
 * Permanently deleting this record would take its invoices with it, so it is refused.
 */
trait KeepsInvoices
{
    /**
     * @return Builder<Invoice>
     */
    abstract protected function keptInvoices(): Builder;

    public function hasInvoices(): bool
    {
        return $this->keptInvoices()->exists();
    }

    protected static function bootKeepsInvoices(): void
    {
        static::forceDeleting(fn (self $model): ?bool => $model->hasInvoices() ? false : null);
    }
}
