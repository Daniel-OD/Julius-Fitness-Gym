<?php

namespace App\Filament\Auth;

use Filament\Actions\Action;
use Filament\Auth\MultiFactor\App\AppAuthentication;

/**
 * Adds steps for iPhone and Android to the window where the code app is linked.
 */
class StaffAppAuthentication extends AppAuthentication
{
    /**
     * @return array<Action>
     */
    #[\Override]
    public function getActions(): array
    {
        return array_map(
            fn (Action $action): Action => $action->getName() === 'setUpAppAuthentication'
                ? $action
                    ->modalDescription(__('app.two_step.help.intro'))
                    ->modalContent(view('filament.auth.two-step-help'))
                : $action,
            parent::getActions(),
        );
    }
}
