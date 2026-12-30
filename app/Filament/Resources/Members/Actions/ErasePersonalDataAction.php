<?php

namespace App\Filament\Resources\Members\Actions;

use App\Filament\Resources\Members\MemberResource;
use App\Models\Member;
use App\Services\Members\MemberPersonalData;
use Filament\Actions\Action;

/**
 * Takes the place of permanent deletion for a member who has invoices, and answers
 * an erasure request sent from the member portal.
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
            ->modalDescription(fn (Member $record): string => $record->hasInvoices()
                ? __('app.invoices.erase_help')
                : __('app.member_data.erase_all_help'))
            ->visible(fn (Member $record): bool => $record->hasInvoices() || $record->deletion_requested_at !== null)
            ->authorize(fn (Member $record): bool => auth()->user()?->can('forceDelete', $record) ?? false)
            ->successNotificationTitle(__('app.invoices.erased'))
            ->action(function (Action $action, Member $record): void {
                app(MemberPersonalData::class)->erase($record);
                $action->success();
            })
            ->successRedirectUrl(fn (): string => MemberResource::getUrl('index'));
    }
}
