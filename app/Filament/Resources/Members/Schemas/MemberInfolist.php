<?php

namespace App\Filament\Resources\Members\Schemas;

use App\Models\Member;
use App\Services\Subscriptions\SubscriptionExpiringEmailService;
use App\Support\InitialsAvatar;
use Filament\Actions\Action;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\HtmlString;

class MemberInfolist
{
    /**
     * Configure the member "view" infolist schema.
     */
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make()
                    ->heading(function (Member $record): HtmlString {
                        $status = $record->status;

                        if ($status === null) {
                            return new HtmlString(e(__('app.ui.details')));
                        }

                        $html = Blade::render(
                            '<x-filament::badge class="inline-flex ml-2" :color="$color">
                                {{ $label }}
                            </x-filament::badge>',
                            [
                                'color' => $status->getColor(),
                                'label' => $status->getLabel(),
                            ]
                        );

                        return new HtmlString(e(__('app.ui.details')).' '.$html);
                    })
                    ->schema([
                        ImageEntry::make('photo')
                            ->hiddenLabel()
                            ->disk('member_photos')
                            ->visibility('private')
                            ->defaultImageUrl(fn (Member $record): string => InitialsAvatar::url($record->name))
                            ->size(180)
                            ->circular()
                            ->columnSpan(1),
                        Group::make()
                            ->schema([
                                TextEntry::make('code')
                                    ->label(__('app.fields.member_code')),
                                TextEntry::make('name')->label(__('app.fields.name')),
                                TextEntry::make('gender')
                                    ->formatStateUsing(fn (string $state): string => self::optionLabel('gender', $state))->label(__('app.fields.gender'))->placeholder(__('app.placeholders.na')),
                                TextEntry::make('email')->label(__('app.fields.email'))->placeholder(__('app.placeholders.na')),
                                TextEntry::make('contact')->label(__('app.fields.contact')),
                                TextEntry::make('emergency_contact')->label(__('app.fields.emergency_contact'))->placeholder(__('app.placeholders.na')),
                                TextEntry::make('dob')
                                    ->label(__('app.fields.dob'))
                                    ->date('d-m-Y')->placeholder(__('app.placeholders.na')),
                                TextEntry::make('source')
                                    ->formatStateUsing(fn (string $state): string => self::optionLabel('source', $state))
                                    ->label(__('app.fields.source'))
                                    ->placeholder(__('app.placeholders.na')),
                                TextEntry::make('goal')
                                    ->formatStateUsing(fn (string $state): string => self::optionLabel('goal', $state))
                                    ->label(__('app.fields.goal'))
                                    ->placeholder(__('app.placeholders.na')),
                                TextEntry::make('privacy_accepted_at')
                                    ->label(__('app.member_data.consent_date'))
                                    ->dateTime('d-m-Y H:i')
                                    ->placeholder(__('app.member_data.consent_missing')),
                            ])->columnSpan(4)->columns(3),
                    ])->columns(5),
                Section::make(__('app.ui.location'))
                    ->columns(3)
                    ->schema([
                        TextEntry::make('address')->label(__('app.fields.address'))->placeholder(__('app.placeholders.na')),
                        Group::make()
                            ->schema([
                                TextEntry::make('country')->label(__('app.fields.country'))->placeholder(__('app.placeholders.na')),
                                TextEntry::make('state')
                                    ->label(__('app.fields.state'))
                                    ->placeholder(__('app.placeholders.na')),
                                TextEntry::make('city')
                                    ->label(__('app.fields.city'))
                                    ->placeholder(__('app.placeholders.na')),
                                TextEntry::make('pincode')->label(__('app.fields.pincode'))->placeholder(__('app.placeholders.na')),
                            ])
                            ->columnSpan(2)
                            ->columns(4),
                    ]),
                Section::make(__('app.member_notifications.section_title'))
                    ->schema([
                        TextEntry::make('expiring_notifications_hint')
                            ->hiddenLabel()
                            ->state(fn (): string => __('app.member_notifications.auto_hint')),
                        Actions::make([
                            Action::make('send_expiring_notification')
                                ->label(__('app.actions.send_expiration_notification_now'))
                                ->icon('heroicon-o-envelope')
                                ->color('info')
                                ->requiresConfirmation()
                                ->modalHeading(__('app.actions.send_expiration_notification_now'))
                                ->modalDescription(function (Member $record): string {
                                    $subscription = app(SubscriptionExpiringEmailService::class)
                                        ->findActiveSubscriptionForMember($record);

                                    return __('app.notifications.expiring_email_confirm', [
                                        'member' => $record->name ?? '—',
                                        'expires_at' => $subscription?->end_date?->translatedFormat('d M Y') ?? '—',
                                    ]);
                                })
                                ->visible(fn (Member $record): bool => app(SubscriptionExpiringEmailService::class)
                                    ->findActiveSubscriptionForMember($record) !== null)
                                ->action(function (Member $record): void {
                                    $service = app(SubscriptionExpiringEmailService::class);
                                    $subscription = $service->findActiveSubscriptionForMember($record);

                                    if (! $service->emailsEnabled()) {
                                        Notification::make()
                                            ->title(__('app.notifications.emails_disabled'))
                                            ->warning()
                                            ->send();

                                        return;
                                    }

                                    if ($subscription === null) {
                                        return;
                                    }

                                    $result = $service->dispatchExpiringEmail($subscription);

                                    if ($result['sent']) {
                                        Notification::make()
                                            ->title(__('app.notifications.expiring_email_sent', ['email' => $result['email']]))
                                            ->success()
                                            ->send();

                                        return;
                                    }

                                    Notification::make()
                                        ->title(__('app.notifications.member_has_no_email'))
                                        ->warning()
                                        ->send();
                                }),
                        ]),
                    ]),

            ]);
    }

    /**
     * The translated label of a stored option, or the stored text when there is none.
     */
    private static function optionLabel(string $group, string $value): string
    {
        $key = "app.options.{$group}.{$value}";

        return Lang::has($key) ? (string) __($key) : $value;
    }
}
