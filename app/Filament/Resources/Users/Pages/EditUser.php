<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\Actions\TwoStepActions;
use App\Filament\Resources\Users\Actions\ResetUserPasswordAction;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

/**
 * @property-read User $record
 */
class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    #[\Override]
    public function getTitle(): string
    {
        return __('app.actions.edit').': '.$this->getRecordTitle();
    }

    #[\Override]
    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            ResetUserPasswordAction::make()->color('gray'),
            ActionGroup::make(TwoStepActions::all())
                ->label('2FA')
                ->icon('heroicon-o-device-phone-mobile')
                ->color('gray')
                ->button(),
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }

    #[\Override]
    public function getBreadcrumbs(): array
    {
        return [
            __('app.navigation.groups.administration'),
            UserResource::getUrl('index') => UserResource::getNavigationLabel(),
            $this->record->name,
        ];
    }
}
