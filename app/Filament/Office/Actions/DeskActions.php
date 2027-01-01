<?php

namespace App\Filament\Office\Actions;

use App\Filament\Resources\Members\Schemas\MemberForm;
use App\Helpers\Helpers;
use App\Models\Invoice;
use App\Models\Member;
use App\Models\Plan;
use App\Services\Desk\DeskSaleService;
use App\Services\Members\MemberOnboardingService;
use App\Support\AppConfig;
use App\Support\Billing\InvoiceCalculator;
use App\Support\Data;
use App\Support\Roles\RoleAccess;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Database\Eloquent\Builder;

/**
 * What an employee does with money at the desk. Deliberately narrow: no discounts,
 * no editing or deleting of members, subscriptions, invoices or payments.
 */
final class DeskActions
{
    public static function allowed(): bool
    {
        $user = auth()->user();

        return $user !== null && ($user->isAdministrator() || $user->can(RoleAccess::DESK_SALES));
    }

    public static function newMember(): Action
    {
        return self::base('newMember', 'new', 'heroicon-o-user-plus')
            ->schema([
                ...MemberForm::onboardingMemberStep(),
                ...self::saleFields(required: false),
            ])
            ->action(function (array $data): void {
                $today = Carbon::today(AppConfig::timezone())->toDateString();
                $plan = Plan::find($data['plan_id'] ?? null);

                // Only the fields of the form: no discount, date or number can be slipped in.
                $member = app(MemberOnboardingService::class)->create([
                    ...$data,
                    'plan_id' => $plan?->id,
                    'end_date' => null,
                    'invoice_date' => $today,
                    'invoice_due_date' => $today,
                    'invoice_number' => null,
                    'discount' => null,
                    'discount_amount' => null,
                    'discount_note' => null,
                    'is_free' => false,
                ]);

                $invoice = $plan === null ? null : Invoice::query()
                    ->whereHas('subscription', fn (Builder $query): Builder => $query->where('member_id', $member->id))
                    ->latest('id')
                    ->first();

                self::done($invoice === null
                    ? __('app.desk.added', ['name' => $member->name])
                    : self::soldMessage($member, $invoice));
            });
    }

    public static function sellSubscription(): Action
    {
        return self::base('sellSubscription', 'sell', 'heroicon-o-ticket')
            ->schema([
                Select::make('member_id')
                    ->label(__('app.desk.member'))
                    ->placeholder(__('app.desk.search'))
                    ->searchable()
                    ->getSearchResultsUsing(fn (string $search): array => Member::query()
                        ->where(fn (Builder $query): Builder => $query
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('contact', 'like', "%{$search}%")
                            ->orWhere('code', 'like', "%{$search}%"))
                        ->orderBy('name')
                        ->limit(20)
                        ->get()
                        ->mapWithKeys(fn (Member $member): array => [$member->id => self::memberLabel($member)])
                        ->all())
                    ->getOptionLabelUsing(fn (mixed $value): ?string => ($member = Member::find($value)) ? self::memberLabel($member) : null)
                    ->required()
                    ->live()
                    ->afterStateUpdated(function (Set $set, mixed $state): void {
                        if ($member = Member::find($state)) {
                            $set('start_date', app(DeskSaleService::class)->nextStartDate($member));
                        }
                    })
                    ->helperText(function (Get $get): ?string {
                        $owed = (float) app(DeskSaleService::class)->openInvoices()
                            ->whereHas('subscription', fn (Builder $query): Builder => $query->where('member_id', $get('member_id')))
                            ->sum('due_amount');

                        return $owed > 0 ? __('app.desk.owes', ['amount' => Helpers::formatCurrency($owed)]) : null;
                    }),
                ...self::saleFields(required: true),
            ])
            ->action(function (array $data): void {
                $member = Member::findOrFail($data['member_id']);

                $invoice = app(DeskSaleService::class)->sell($member, [
                    'plan_id' => Data::int($data['plan_id']),
                    'start_date' => Data::string($data['start_date']),
                    'payment_method' => Data::string($data['payment_method']),
                    'paid_amount' => Data::float($data['paid_amount'] ?? 0),
                ]);

                self::done(self::soldMessage($member, $invoice));
            });
    }

    public static function takePayment(): Action
    {
        return self::base('takePayment', 'take', 'heroicon-o-banknotes')
            ->schema([
                Select::make('invoice_id')
                    ->label(__('app.desk.invoice'))
                    ->placeholder(__('app.desk.search'))
                    ->options(fn (): array => app(DeskSaleService::class)->openInvoices()
                        ->with(['subscription.member', 'subscription.plan'])
                        ->orderByDesc('id')
                        ->get()
                        ->mapWithKeys(fn (Invoice $invoice): array => [$invoice->id => implode(' · ', array_filter([
                            $invoice->subscription?->member?->name,
                            $invoice->subscription?->plan?->name,
                            Helpers::formatCurrency((float) $invoice->due_amount),
                            $invoice->number,
                        ]))])
                        ->all())
                    ->noOptionsMessage(__('app.desk.none'))
                    ->searchable()
                    ->required()
                    ->live()
                    ->afterStateUpdated(fn (Set $set, mixed $state): mixed => $set(
                        'amount',
                        app(DeskSaleService::class)->openInvoices()->find($state)?->due_amount,
                    )),
                self::amountField('amount')
                    ->required()
                    ->minValue(0.01)
                    ->maxValue(fn (Get $get): float => (float) app(DeskSaleService::class)->openInvoices()->find($get('invoice_id'))?->due_amount),
                self::paymentMethodField(),
            ])
            ->action(function (array $data): void {
                $payment = app(DeskSaleService::class)->collect(
                    Data::int($data['invoice_id']),
                    Data::float($data['amount']),
                    Data::string($data['payment_method']),
                );

                if ($payment === null) {
                    Notification::make()->title(__('app.desk.stale'))->warning()->send();

                    return;
                }

                $invoice = Invoice::with('subscription.member')->findOrFail($payment->invoice_id);

                self::done(__('app.desk.taken', [
                    'name' => $invoice->subscription?->member?->name,
                    'paid' => Helpers::formatCurrency((float) $payment->amount),
                    'due' => Helpers::formatCurrency((float) $invoice->due_amount),
                ]));
            });
    }

    private static function base(string $name, string $key, string $icon): Action
    {
        return Action::make($name)
            ->label(__("app.desk.{$key}"))
            ->icon($icon)
            ->size('xl')
            ->color('gray')
            ->extraAttributes(['class' => 'jf-desk-tile'])
            ->modalWidth('lg')
            // A stray tap on a tablet must not throw away what was typed.
            ->closeModalByClickingAway(false)
            ->modalSubmitActionLabel(__('app.desk.save'))
            ->visible(fn (): bool => self::allowed())
            ->authorize(fn (): bool => self::allowed());
    }

    /**
     * Plan, start date and the money received. Without $required the plan may be left empty.
     *
     * @return array<int, Component>
     */
    private static function saleFields(bool $required): array
    {
        $hasPlan = fn (Get $get): bool => $required || filled($get('plan_id'));

        return [
            Select::make('plan_id')
                ->label(__('app.fields.plan'))
                ->options(fn (): array => Plan::query()
                    ->orderBy('name')
                    ->get()
                    ->mapWithKeys(fn (Plan $plan): array => [
                        $plan->id => "{$plan->name} · ".Helpers::formatCurrency(self::total($plan)),
                    ])
                    ->all())
                ->required($required)
                ->helperText($required ? null : __('app.help.member_plan_optional'))
                ->live(),
            DatePicker::make('start_date')
                ->label(__('app.fields.start_date'))
                ->default(fn (): string => Carbon::today(AppConfig::timezone())->toDateString())
                ->visible($hasPlan)
                ->required(),
            self::amountField('paid_amount')
                ->default(0)
                ->minValue(0)
                ->maxValue(fn (Get $get): float => self::total(Plan::find($get('plan_id'))))
                ->helperText(fn (Get $get): string => __('app.desk.total', [
                    'amount' => Helpers::formatCurrency(self::total(Plan::find($get('plan_id')))),
                ]))
                ->suffixAction(Action::make('payInFull')
                    ->label(__('app.subscriptions.pay_in_full'))
                    ->link()
                    ->action(fn (Get $get, Set $set): mixed => $set('paid_amount', self::total(Plan::find($get('plan_id'))))))
                ->visible($hasPlan),
            self::paymentMethodField()->visible($hasPlan),
        ];
    }

    private static function amountField(string $name): TextInput
    {
        return TextInput::make($name)
            ->label(__('app.desk.amount'))
            ->numeric()
            ->inputMode('decimal')
            ->prefix(Helpers::getCurrencySymbol());
    }

    private static function paymentMethodField(): Radio
    {
        return Radio::make('payment_method')
            ->label(__('app.desk.method'))
            ->options(['cash' => __('app.desk.cash'), 'card' => __('app.desk.card')])
            ->default('cash')
            ->inline()
            ->inlineLabel(false)
            ->live()
            ->helperText(fn (Get $get): ?string => $get('payment_method') === 'card' ? __('app.desk.card_hint') : null)
            ->required();
    }

    private static function total(?Plan $plan): float
    {
        return $plan === null ? 0.0 : (float) InvoiceCalculator::summary(
            round((float) $plan->amount, 2),
            (float) (Helpers::getTaxRate() ?: 0),
            0,
            0,
        )['total'];
    }

    private static function memberLabel(Member $member): string
    {
        return implode(' · ', array_filter([$member->name, $member->contact, $member->code]));
    }

    private static function soldMessage(Member $member, Invoice $invoice): string
    {
        return __('app.desk.sold', [
            'name' => $member->name,
            'paid' => Helpers::formatCurrency((float) $invoice->paid_amount),
            'due' => Helpers::formatCurrency((float) $invoice->due_amount),
        ]);
    }

    private static function done(string $message): void
    {
        Notification::make()
            ->title(__('app.desk.saved'))
            ->body($message)
            ->success()
            ->persistent()
            ->send();
    }
}
