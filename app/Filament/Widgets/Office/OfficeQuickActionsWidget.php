<?php

namespace App\Filament\Widgets\Office;

use App\Filament\Office\Actions\DeskActions;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Widgets\Widget;

/**
 * What the front desk does most, one tap away at the top of the page.
 */
class OfficeQuickActionsWidget extends Widget implements HasActions, HasSchemas
{
    use InteractsWithActions;
    use InteractsWithSchemas;

    protected static ?int $sort = -55;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.office.widgets.quick-actions';

    protected static bool $isLazy = false;

    public function newMemberAction(): Action
    {
        return DeskActions::newMember();
    }

    public function sellSubscriptionAction(): Action
    {
        return DeskActions::sellSubscription();
    }

    public function takePaymentAction(): Action
    {
        return DeskActions::takePayment();
    }
}
