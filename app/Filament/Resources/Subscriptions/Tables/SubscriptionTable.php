<?php

namespace App\Filament\Resources\Subscriptions\Tables;

use App\Filament\Resources\Plans\PlanResource;
use App\Filament\Resources\Subscriptions\Schemas\SubscriptionForm;
use App\Filament\Resources\Subscriptions\SubscriptionResource;
use App\Helpers\Helpers;
use App\Models\Member;
use App\Models\Plan;
use App\Models\Subscription;
use App\Services\Subscriptions\SubscriptionExpiringEmailService;
use App\Services\WhatsAppService;
use App\Support\AppConfig;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class SubscriptionTable
{
    /**
     * Configure the subscription table schema.
     */
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('member.name')
                    ->label(__('app.fields.member'))
                    ->description(fn ($record): string => $record->member->code ?? '—'),
                TextColumn::make('plan.name')
                    ->label(__('app.fields.plan'))
                    ->description(fn ($record): string => $record->plan->code ?? '—'),
                TextColumn::make('plan.amount')
                    ->label(__('app.fields.amount'))
                    ->alignRight()
                    ->formatStateUsing(fn ($state): string => Helpers::formatCurrency((float) $state))
                    ->toggleable(),
                TextColumn::make('start_date')
                    ->label(__('app.fields.start_date'))
                    ->date(),
                TextColumn::make('end_date')
                    ->label(__('app.fields.end_date'))
                    ->date(),
                TextColumn::make('created_at')
                    ->date()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('status')
                    ->badge(),
            ])
            ->emptyStateIcon(
                ! Member::exists()
                    ? 'heroicon-o-user-group'
                    : (! Plan::exists()
                        ? 'heroicon-o-pencil-square'
                        : 'heroicon-o-ticket'
                    )
            )
            ->emptyStateHeading(function ($livewire): string {
                if (! Member::exists()) {
                    return __('app.empty.no_records', ['records' => __('app.resources.members.plural')]);
                }

                if (! Plan::exists()) {
                    return __('app.empty.no_records', ['records' => __('app.resources.plans.plural')]);
                }

                $records = (string) __('app.resources.subscriptions.plural');
                $tab = (string) ($livewire->activeTab ?? 'all');
                $status = $tab !== 'all' ? (string) __('app.status.'.$tab) : null;

                $dates = $livewire->getTableFilterState('date') ?? [];
                [$from, $to] = [$dates['date_from'] ?? null, $dates['date_to'] ?? null];

                if (! $from && ! $to) {
                    return $status
                        ? __('app.empty.no_status_records', ['status' => $status, 'records' => $records])
                        : __('app.empty.no_records', ['records' => $records]);
                }

                if ($tab === 'all') {
                    return __('app.empty.no_records_in_range', ['records' => $records]);
                }

                return Subscription::where('status', $tab)->exists()
                    ? __('app.empty.no_status_records_in_range', ['status' => $status, 'records' => $records])
                    : __('app.empty.no_status_records', ['status' => $status, 'records' => $records]);
            })
            ->emptyStateDescription(function ($livewire): string {
                if (! Member::exists()) {
                    return __('app.empty.create_to_get_started', ['resource' => __('app.resources.members.singular')]);
                }

                if (! Plan::exists()) {
                    return __('app.empty.create_to_get_started', ['resource' => __('app.resources.plans.singular')]);
                }

                $records = __('app.resources.subscriptions.plural');
                $record = __('app.resources.subscriptions.singular');
                $tab = (string) ($livewire->activeTab ?? 'all');
                $status = $tab !== 'all' ? (string) __('app.status.'.$tab) : null;

                $dates = $livewire->getTableFilterState('date') ?? [];
                [$fromRaw, $toRaw] = [$dates['date_from'] ?? null, $dates['date_to'] ?? null];

                if (! $fromRaw && ! $toRaw) {
                    return $status
                        ? __('app.empty.no_records_marked_as', ['records' => $records, 'status' => $status])
                        : __('app.empty.create_to_get_started', ['resource' => $record]);
                }

                $from = $fromRaw ? Carbon::parse($fromRaw)->format('d-m-Y') : (string) __('app.common.the_beginning');
                $to = $toRaw ? Carbon::parse($toRaw)->format('d-m-Y') : (string) __('app.common.today');

                if ($tab === 'all') {
                    return __('app.empty.found_none_between', ['records' => $records, 'from' => $from, 'to' => $to]);
                }

                if (! Subscription::where('status', $tab)->exists()) {
                    return __('app.empty.no_records_marked_as', ['records' => $records, 'status' => $status]);
                }

                return __('app.empty.found_none_status_between', ['status' => $status, 'records' => $records, 'from' => $from, 'to' => $to]);
            })
            ->emptyStateActions([
                CreateAction::make()
                    ->icon('heroicon-o-plus')
                    ->label(__('app.actions.new', ['resource' => __('app.resources.subscriptions.singular')]))
                    ->visible(fn (): bool => Member::exists() && Plan::exists()),
                Action::make('create_member')
                    ->icon('heroicon-o-plus')
                    ->label(__('app.actions.new', ['resource' => __('app.resources.members.singular')]))
                    ->url(fn (): string => route('filament.admin.resources.members.create'))
                    ->hidden(fn () => Member::exists()),
                Action::make('create_plan')
                    ->icon('heroicon-o-plus')
                    ->label(__('app.actions.new', ['resource' => __('app.resources.plans.singular')]))
                    ->url(fn (): string => PlanResource::getUrl('index'))
                    ->hidden(fn () => Plan::exists()),
            ])
            ->filters([
                TrashedFilter::make(),
                Filter::make('date')
                    ->schema([
                        DatePicker::make('date_from')
                            ->label(__('app.fields.date_from'))
                            ->native(false)
                            ->suffixIcon('heroicon-m-calendar-days'),
                        DatePicker::make('date_to')
                            ->label(__('app.fields.date_to'))
                            ->native(false)
                            ->suffixIcon('heroicon-m-calendar-days'),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when(
                            $data['date_from'],
                            fn (Builder $query, $date): Builder => $query->whereDate('created_at', '>=', $date),
                        )
                        ->when(
                            $data['date_to'],
                            fn (Builder $query, $date): Builder => $query->whereDate('created_at', '<=', $date),
                        )),
            ])
            ->recordActions([
                ActionGroup::make([
                    ActionGroup::make([
                        Action::make('heading')
                            ->label(__('app.actions.change_status'))
                            ->disabled()
                            ->color('gray')
                            ->hidden(fn ($record): bool => in_array($record->status?->value, ['expired', 'upcoming', 'renewed'], true)),
                        Action::make('mark_expiring')
                            ->authorize('update')
                            ->label(__('app.actions.mark_as_expiring'))
                            ->color('warning')
                            ->requiresConfirmation()
                            ->action(fn (Subscription $record) => tap($record, function ($r): void {
                                $r->update(['status' => 'expiring']);
                                Notification::make()
                                    ->title(__('app.notifications.subscription_marked_as_expiring'))
                                    ->warning()
                                    ->send();
                            }))
                            ->visible(fn ($record): bool => $record->status?->value === 'ongoing'),
                        Action::make('mark_expired')
                            ->authorize('update')
                            ->label(__('app.actions.mark_as_expired'))
                            ->color('danger')
                            ->requiresConfirmation()
                            ->action(fn (Subscription $record) => tap($record, function ($r): void {
                                $r->update(['status' => 'expired']);
                                Notification::make()
                                    ->title(__('app.notifications.subscription_marked_as_expired'))
                                    ->danger()
                                    ->send();
                            }))
                            ->visible(fn ($record): bool => in_array($record->status?->value, ['ongoing', 'expiring'], true)),
                    ])->dropdown(false),
                    ActionGroup::make([
                        Action::make('heading_actions')
                            ->label(__('app.actions.record_actions'))
                            ->disabled()
                            ->color('gray'),
                        Action::make('notify_expiration')
                            ->authorize('update')
                            ->label(__('app.actions.notify_expiration'))
                            ->icon('heroicon-o-envelope')
                            ->color('info')
                            ->requiresConfirmation()
                            ->modalHeading(__('app.actions.notify_expiration'))
                            ->modalDescription(fn (Subscription $record): string => __('app.notifications.expiring_email_confirm', [
                                'member' => $record->member->name ?? '—',
                                'expires_at' => $record->end_date->translatedFormat('d M Y'),
                            ]))
                            ->visible(fn (Subscription $record): bool => app(SubscriptionExpiringEmailService::class)
                                ->isEligibleForManualNotification($record))
                            ->action(function (Subscription $record): void {
                                $service = app(SubscriptionExpiringEmailService::class);
                                $result = $service->dispatchExpiringEmail($record);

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
                        Action::make('send_expiry_whatsapp')
                            ->authorize('update')
                            ->label(__('app.actions.send_expiry_whatsapp'))
                            ->icon('heroicon-o-chat-bubble-left-right')
                            ->color('success')
                            ->requiresConfirmation()
                            ->visible(fn (Subscription $record): bool => app(WhatsAppService::class)->isEnabled()
                                && filled($record->member?->contact)
                                && in_array($record->status?->value, ['ongoing', 'expiring', 'expired'], true))
                            ->action(function (Subscription $record): void {
                                $whatsApp = app(WhatsAppService::class);
                                $member = $record->member;

                                if (! $member) {
                                    Notification::make()
                                        ->title(__('app.notifications.whatsapp_no_phone'))
                                        ->warning()
                                        ->send();

                                    return;
                                }

                                $daysLeft = max(0, (int) now()->diffInDays($record->end_date, false));
                                $sent = $whatsApp->sendSubscriptionExpiry($member, $record, $daysLeft);

                                if ($sent) {
                                    Notification::make()
                                        ->title(__('app.notifications.whatsapp_sent'))
                                        ->success()
                                        ->send();
                                } else {
                                    Notification::make()
                                        ->title(__('app.notifications.whatsapp_failed'))
                                        ->danger()
                                        ->send();
                                }
                            }),
                        Action::make('renew')
                            ->authorize('update')
                            ->label(__('app.actions.renew'))
                            ->icon('heroicon-m-arrow-path')
                            ->color('success')
                            ->modalHeading(__('app.actions.renew'))
                            ->modalSubmitActionLabel(__('app.actions.renew'))
                            ->modalWidth('6xl')
                            ->closeModalByClickingAway(false)
                            ->visible(function (Subscription $record): bool {
                                if (! in_array($record->status?->value, ['expiring', 'expired'], true)) {
                                    return false;
                                }

                                if ($record->renewals()->exists()) {
                                    return false;
                                }

                                $today = Carbon::today(AppConfig::timezone());

                                return ! Subscription::query()
                                    ->where('member_id', $record->member_id)
                                    ->whereDate('start_date', '>', $today)
                                    ->exists();
                            })
                            ->schema(fn (Subscription $record): array => SubscriptionForm::renewSchema($record))
                            ->action(function (Subscription $record, array $data): void {
                                SubscriptionForm::handleRenew($record, $data);
                            }),
                        ViewAction::make()
                            ->url(fn ($record): string => SubscriptionResource::getUrl('view', ['record' => $record])),
                        EditAction::make()
                            ->hiddenLabel()
                            ->hidden(fn ($record): bool => in_array($record->status?->value, ['expired', 'renewed'], true))
                            ->url(fn ($record): string => SubscriptionResource::getUrl('edit', ['record' => $record])),
                        DeleteAction::make()->hiddenLabel(),
                    ])->dropdown(false),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('notify_expiration')
                        ->authorizeIndividualRecords('update')
                        ->label(__('app.actions.notify_expiration_bulk'))
                        ->icon('heroicon-o-envelope')
                        ->requiresConfirmation()
                        ->action(function (Collection $records): void {
                            $service = app(SubscriptionExpiringEmailService::class);
                            $sent = 0;
                            $skipped = 0;

                            foreach ($records as $subscription) {
                                if (! $subscription instanceof Subscription) {
                                    $skipped++;

                                    continue;
                                }

                                $result = $service->dispatchExpiringEmail($subscription);

                                if ($result['sent']) {
                                    $sent++;
                                } else {
                                    $skipped++;
                                }
                            }

                            Notification::make()
                                ->title(__('app.notifications.expiring_email_bulk_result', [
                                    'sent' => $sent,
                                    'skipped' => $skipped,
                                ]))
                                ->success()
                                ->send();
                        }),
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ])
            ->modifyQueryUsing(fn (Builder $query) => $query
                ->withoutGlobalScopes([
                    SoftDeletingScope::class,
                ])
                ->with(['member', 'plan'])
                ->withCount('renewals'));
    }
}
