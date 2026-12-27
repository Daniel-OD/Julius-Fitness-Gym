<?php

namespace App\Filament\Widgets\Office;

use Filament\Widgets\Widget;

/**
 * The two things the front desk does most, one tap away at the top of the page.
 */
class OfficeQuickActionsWidget extends Widget
{
    protected static ?int $sort = -55;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.office.widgets.quick-actions';

    protected static bool $isLazy = false;
}
