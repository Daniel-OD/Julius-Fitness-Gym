<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum StockMovementType: string implements HasLabel
{
    case Initial = 'initial';
    case Delivery = 'delivery';
    case Sale = 'sale';
    case SaleCancelled = 'sale_cancelled';
    case Correction = 'correction';
    case Gift = 'gift';
    case StaffUse = 'staff_use';
    case Expired = 'expired';

    /**
     * Ways a product leaves without being sold.
     *
     * @return list<self>
     */
    public static function unpaid(): array
    {
        return [self::Gift, self::StaffUse, self::Expired];
    }

    public function getLabel(): string
    {
        return __("app.products.movement.{$this->value}");
    }
}
