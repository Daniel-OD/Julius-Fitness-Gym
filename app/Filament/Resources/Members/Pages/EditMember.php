<?php

namespace App\Filament\Resources\Members\Pages;

use App\Filament\Resources\Members\Actions\ErasePersonalDataAction;
use App\Filament\Resources\Members\Actions\ResetMemberPasswordAction;
use App\Filament\Resources\Members\MemberResource;
use App\Models\Member;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

/**
 * @property-read Member $record
 */
class EditMember extends EditRecord
{
    protected static string $resource = MemberResource::class;

    #[\Override]
    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            ResetMemberPasswordAction::make()->color('gray'),
            DeleteAction::make(),
            ForceDeleteAction::make()
                ->hidden(fn (Member $record): bool => $record->hasInvoices()),
            ErasePersonalDataAction::make(),
            RestoreAction::make(),
        ];
    }

    #[\Override]
    public function getSubheading(): ?string
    {
        $requestedAt = $this->record->deletion_requested_at;

        return $requestedAt === null
            ? null
            : __('app.member_data.staff_notice', ['date' => $requestedAt->format('d.m.Y')]);
    }

    #[\Override]
    public function getTitle(): string
    {
        return __('app.actions.edit', ['resource' => MemberResource::getModelLabel()]);
    }

    #[\Override]
    public function getBreadcrumbs(): array
    {
        return [
            __('app.navigation.groups.memberships'),
            MemberResource::getUrl('index') => MemberResource::getNavigationLabel(),
            $this->record->name,
        ];
    }
}
