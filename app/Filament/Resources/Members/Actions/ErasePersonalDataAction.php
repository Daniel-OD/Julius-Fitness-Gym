<?php

namespace App\Filament\Resources\Members\Actions;

use App\Filament\Resources\Members\MemberResource;
use App\Models\Member;
use App\Services\Members\MemberPersonalData;
use Filament\Actions\Action;

/**
 * Takes the place of permanent deletion for a member who has invoices.
 */
final class ErasePersonalDataAction
{
    public static function make(): Action
    {
        return Action::make('erasePersonalData')
            ->label(__('app.invoices.erase'))
            ->icon('heroicon-o-shield-exclamation')
            ->color('danger')
            ->requiresConfirmation()
            ->modalDescription(__('app.invoices.erase_help'))
            ->visible(fn (Member $record): bool => $record->hasInvoices())
            ->authorize(fn (Member $record): bool => auth()->user()?->can('forceDelete', $record) ?? false)
            ->successNotificationTitle(__('app.invoices.erased'))
            ->action(function (Action $action, Member $record): void {
                app(MemberPersonalData::class)->erase($record);
                $action->success();
            })
            ->successRedirectUrl(fn (): string => MemberResource::getUrl('index'));
    }
}
