<?php

namespace App\Filament\Resources\Users\Actions;

use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;

/**
 * For a colleague who lost both the phone and the recovery codes.
 */
class ResetTwoStepAction
{
    public static function make(): Action
    {
        return Action::make('reset_two_step')
            ->label(__('app.two_step.reset'))
            ->icon('heroicon-o-device-phone-mobile')
            ->color('warning')
            ->requiresConfirmation()
            ->modalDescription(__('app.two_step.reset_confirm'))
            ->visible(fn (User $record): bool => $record->hasTwoStepSignIn()
                && ! $record->is(auth()->user())
                && (auth()->user()?->can('update', $record) ?? false))
            ->action(function (User $record): void {
                $record->resetTwoStepSignIn();

                Notification::make()
                    ->title(__('app.two_step.reset_done'))
                    ->success()
                    ->send();
            });
    }
}
