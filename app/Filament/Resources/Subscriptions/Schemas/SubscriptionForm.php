<?php

namespace App\Filament\Resources\Subscriptions\Schemas;

use App\Filament\Resources\Members\Pages\CreateMember;
use App\Filament\Resources\Members\RelationManagers\SubscriptionsRelationManager;
use App\Helpers\Helpers;
use App\Models\Invoice;
use App\Models\Member;
use App\Models\Plan;
use App\Models\Subscription;
use App\Services\Subscriptions\SubscriptionRenewalService;
use App\Support\AppConfig;
use App\Support\Billing\InvoiceCalculator;
use App\Support\Billing\PaymentMethod;
use App\Support\Data;
use Carbon\Carbon;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rule;

class SubscriptionForm
{
    /**
     * Default payment method options for forms.
     *
     * @return array<string, string>
     */
    private static function paymentMethodOptions(): array
    {
        return PaymentMethod::options();
    }

    /**
     * Invoice details that have sensible defaults, folded away until reception needs them.
     *
     * @param  array<int, Component>  $fields
     */
    private static function moreInvoiceOptions(array $fields): Section
    {
        return Section::make(__('app.subscriptions.more_invoice_options'))
            ->description(__('app.subscriptions.more_invoice_options_hint'))
            ->collapsible()
            ->collapsed()
            ->compact()
            ->columns(['default' => 1, 'md' => 2])
            ->columnSpanFull()
            ->schema($fields);
    }

    /**
     * One click to record that the member paid the whole invoice.
     */
    private static function payInFullAction(Closure $recalculate): Action
    {
        return Action::make('payInFull')
            ->label(__('app.subscriptions.pay_in_full'))
            ->link()
            ->action(function (Get $get, Set $set) use ($recalculate): void {
                $set('paid_amount', self::floatState($get, 'total_amount'));
                $recalculate($get, $set);
            });
    }

    /**
     * Configure the subscription form schema.
     */
    public static function configure(Schema $schema): Schema
    {
        $panelId = filament()->getCurrentPanel()?->getId();

        return $schema
            ->columns(1)
            ->components([
                // Office-only: subscription type + internal note
                Section::make(__('app.subscriptions.office_section'))
                    ->schema([
                        Select::make('type')
                            ->label(__('app.subscriptions.type'))
                            ->options([
                                'official' => __('app.subscriptions.type_official'),
                                'internal' => __('app.subscriptions.type_internal'),
                            ])
                            ->default('official')
                            ->required(),
                        Textarea::make('internal_note')
                            ->label(__('app.subscriptions.internal_note'))
                            ->rows(2)
                            ->nullable(),
                    ])
                    ->columns(2)
                    ->visible(fn (): bool => $panelId === 'office'),
                Group::make()
                    ->columns(6)
                    ->columnSpanFull()
                    ->schema([
                        Select::make('member_id')
                            ->columnSpan(['lg' => 2])
                            ->relationship('member', 'name')
                            ->label(__('app.fields.member'))
                            ->placeholder(__('app.placeholders.select_member'))
                            ->getOptionLabelFromRecordUsing(fn (Member $record): string => "{$record->code} - {$record->name}")
                            ->hiddenOn([SubscriptionsRelationManager::class, CreateMember::class])
                            ->required(),
                        Select::make('plan_id')
                            ->columnSpan(fn ($livewire): array => ['lg' => ($livewire instanceof SubscriptionsRelationManager ||
                                $livewire instanceof CreateMember)
                                ? 4
                                : 2])
                            ->relationship('plan', 'name')
                            ->placeholder(__('app.placeholders.select_plan'))
                            ->searchable(['code', 'name'])
                            ->preload()
                            ->reactive()
                            ->getOptionLabelFromRecordUsing(fn (Plan $record): string => self::formatPlanOptionLabel($record))
                            ->afterStateUpdated(function (Get $get, Set $set): void {
                                $plan = self::planFromState($get);
                                $fee = (float) ($plan->amount ?? 0);
                                $taxRate = Helpers::getTaxRate() ?: 0;

                                $invoices = self::invoiceItems($get);

                                foreach ($invoices as $itemKey => $invoice) {
                                    $discount = Data::float($invoice['discount_amount'] ?? 0);
                                    $paid = Data::float($invoice['paid_amount'] ?? 0);
                                    $summary = InvoiceCalculator::summary(
                                        $fee,
                                        $taxRate,
                                        $discount,
                                        $paid,
                                    );

                                    // set each nested invoice field
                                    $set("invoices.{$itemKey}.subscription_fee", $summary['fee']);
                                    $set("invoices.{$itemKey}.tax", $summary['tax']);
                                    $set("invoices.{$itemKey}.total_amount", $summary['total']);
                                    $set("invoices.{$itemKey}.paid_amount", $summary['paid']);
                                    $set("invoices.{$itemKey}.due_amount", $summary['due']);
                                }

                                $set('end_date', Helpers::calculateSubscriptionEndDate(
                                    self::stringState($get, 'start_date'),
                                    self::intState($get, 'plan_id'),
                                ));
                            })
                            ->required(),
                        DatePicker::make('start_date')
                            ->label(__('app.fields.start_date'))
                            ->live()
                            ->required()
                            ->default(now())
                            ->before('end_date')
                            ->reactive()                         // <— also reactive
                            ->afterStateUpdated(function (Get $get, Set $set): void {
                                $set('end_date', Helpers::calculateSubscriptionEndDate(
                                    self::stringState($get, 'start_date'),
                                    self::intState($get, 'plan_id'),
                                ));
                            }),
                        DatePicker::make('end_date')
                            ->label(__('app.fields.end_date'))
                            ->live()
                            ->required()
                            ->after('start_date')
                            ->disabled()
                            ->dehydrated()
                            ->reactive()
                            ->afterStateHydrated(function (Get $get, Set $set): void {
                                $set('end_date', Helpers::calculateSubscriptionEndDate(
                                    self::stringState($get, 'start_date'),
                                    self::intState($get, 'plan_id'),
                                ));
                            }),
                        FreeSubscriptionFields::toggle()
                            ->visible(fn (string $operation): bool => $operation !== 'edit' && FreeSubscriptionFields::allowed()),
                        FreeSubscriptionFields::reason(),
                    ]),
                Section::make(__('app.titles.invoice_details'))
                    ->hidden(fn (Get $get, string $operation): bool => $operation === 'edit' || (bool) $get('is_free'))
                    ->columnSpanFull()
                    ->schema(
                        [
                            Repeater::make('invoices')
                                ->relationship('invoices')
                                ->itemLabel('')
                                ->hiddenLabel()
                                ->columnSpanFull()
                                ->minItems(1)
                                ->defaultItems(1)
                                ->maxItems(1)
                                ->addable(false)
                                ->deletable(false)
                                ->columns(4)
                                ->extraAttributes(['class' => 'rmv_rept-space'])
                                ->schema([
                                    Group::make()
                                        ->columns(2)
                                        ->columnSpan(3)
                                        ->schema([
                                            TextInput::make('paid_amount')
                                                ->label(__('app.fields.paid_amount'))
                                                ->numeric()
                                                ->suffixAction(self::payInFullAction(self::recalculateInvoiceSummary(...)))
                                                ->minValue(0)
                                                ->debounce(300)
                                                ->default(0)
                                                ->prefix(Helpers::getCurrencySymbol())
                                                ->visible(fn (Get $get): bool => ! PaymentMethod::isOnline(self::stringState($get, 'payment_method')))
                                                ->afterStateUpdated(function (Get $get, Set $set, $livewire, TextInput $component): void {
                                                    $livewire->validateOnly($component->getStatePath());
                                                    self::recalculateInvoiceSummary($get, $set);
                                                }),
                                            Radio::make('payment_method')
                                                ->label(__('app.fields.payment_method'))
                                                ->options(self::paymentMethodOptions())
                                                ->default('cash')
                                                ->inline()
                                                ->inlineLabel(false)
                                                ->reactive()
                                                ->afterStateUpdated(function (Get $get, Set $set, ?string $state): void {
                                                    if (PaymentMethod::isOnline($state)) {
                                                        $set('paid_amount', 0);
                                                    } elseif ($state === 'cash') {
                                                        $set('paid_amount', self::floatState($get, 'total_amount'));
                                                    }

                                                    self::recalculateInvoiceSummary($get, $set);
                                                })
                                                ->required(),
                                            self::moreInvoiceOptions([
                                                self::invoiceNumberField(),
                                                DatePicker::make('date')
                                                    ->label(__('app.fields.date'))
                                                    ->required()
                                                    ->reactive()
                                                    ->default(now())
                                                    ->afterStateUpdated(function (Get $get, Set $set, ?string $state): void {
                                                        $set('number', self::generatedInvoiceNumber($get, 'date', $state));
                                                        if (blank($get('due_date'))) {
                                                            $set('due_date', $state);
                                                        }
                                                    }),
                                                DatePicker::make('due_date')
                                                    ->label(__('app.fields.due_date'))
                                                    ->required()
                                                    ->default(fn (): string => now()->toDateString())
                                                    ->reactive(),
                                                Select::make('discount')
                                                    ->label(__('app.fields.discount'))
                                                    ->options(Helpers::getDiscounts())
                                                    ->live()
                                                    ->reactive()
                                                    ->placeholder(__('app.placeholders.select_discount'))
                                                    ->afterStateUpdated(
                                                        function (Get $get, Set $set): void {
                                                            $fee = self::floatState($get, 'subscription_fee');
                                                            $discountPct = self::intState($get, 'discount') ?? 0;
                                                            $discountAmount = Helpers::getDiscountAmount($discountPct, $fee);

                                                            $set('discount_amount', round($discountAmount));
                                                            self::recalculateInvoiceSummary($get, $set);
                                                        }
                                                    ),
                                                TextInput::make('discount_amount')
                                                    ->label(__('app.fields.discount_amount'))
                                                    ->numeric()
                                                    ->debounce(300)
                                                    ->default(0)
                                                    ->prefix(Helpers::getCurrencySymbol())
                                                    ->maxValue(fn (Get $get): float => self::floatState($get, 'subscription_fee'))
                                                    ->afterStateUpdated(
                                                        function (Get $get, Set $set, $livewire, TextInput $component): void {
                                                            $livewire->validateOnly($component->getStatePath());

                                                            $fee = self::floatState($get, 'subscription_fee');
                                                            $entered = self::floatState($get, 'discount_amount');
                                                            $clamped = min(max($entered, 0), $fee);
                                                            $set('discount_amount', $clamped);

                                                            self::recalculateInvoiceSummary($get, $set);
                                                        }
                                                    ),
                                                Textarea::make('discount_note')
                                                    ->label(__('app.fields.discount_note'))
                                                    ->placeholder(__('app.placeholders.discount_note_example')),
                                            ]),
                                        ]),
                                    Fieldset::make(__('app.titles.summary'))
                                        ->columns(1)
                                        ->columnSpan(1)
                                        ->schema([
                                            TextInput::make('subscription_fee')
                                                ->label(__('app.fields.subscription_fee'))
                                                ->numeric()
                                                ->readOnly()
                                                ->disabled()
                                                ->dehydrated()
                                                ->default(0)
                                                ->prefix(Helpers::getCurrencySymbol())
                                                ->required(),
                                            TextInput::make('tax')
                                                ->visible(fn (): bool => Helpers::getTaxRate() > 0)
                                                ->dehydratedWhenHidden()
                                                ->label(fn (): string => __('app.fields.tax_with_rate', ['rate' => Helpers::getTaxRate()]))
                                                ->numeric()
                                                ->disabled()
                                                ->dehydrated()
                                                ->default(0)
                                                ->prefix(Helpers::getCurrencySymbol())
                                                ->readOnly(),
                                            TextInput::make('total_amount')
                                                ->label(__('app.fields.total_amount'))
                                                ->numeric()
                                                ->readOnly()
                                                ->disabled()
                                                ->dehydrated()
                                                ->default(0)
                                                ->prefix(Helpers::getCurrencySymbol())
                                                ->required(),
                                            TextInput::make('due_amount')
                                                ->label(__('app.fields.due_amount'))
                                                ->numeric()
                                                ->readOnly()
                                                ->disabled()
                                                ->dehydrated()
                                                ->default(0)
                                                ->prefix(Helpers::getCurrencySymbol()),
                                        ]),
                                ]),
                        ]
                    ),
            ]);
    }

    /**
     * Schema components for the Enquiry → Member onboarding wizard subscription step.
     * Flat layout (no nested Repeater) suitable for Action modal context.
     *
     * With $optional, the plan may be left empty and the other fields appear once one is picked.
     *
     * @return array<int, Component>
     */
    public static function onboardingSubscriptionStep(bool $optional = false): array
    {
        $hasPlan = fn (Get $get): bool => ! $optional || filled($get('plan_id'));

        $today = Carbon::today(AppConfig::timezone())->toDateString();

        return [
            Group::make()
                ->columns(5)
                ->schema([
                    Select::make('plan_id')
                        ->label(__('app.fields.plan'))
                        ->options(fn (): array => Plan::query()
                            ->orderBy('name')
                            ->get()
                            ->mapWithKeys(fn (Plan $plan): array => [
                                $plan->id => self::formatPlanOptionLabel($plan),
                            ])
                            ->all())
                        ->searchable()
                        ->live()
                        ->afterStateUpdated(function (Get $get, Set $set): void {
                            $set('end_date', Helpers::calculateSubscriptionEndDate(
                                self::stringState($get, 'start_date'),
                                self::intState($get, 'plan_id'),
                            ));

                            $plan = self::planFromState($get);
                            $fee = round(Data::float($plan?->amount));
                            $discountPct = self::intState($get, 'discount') ?? 0;
                            $discountAmount = round(Helpers::getDiscountAmount($discountPct, $fee));
                            $set('discount_amount', $discountAmount);

                            self::recalculateRenewInvoiceSummary($get, $set);
                        })
                        ->required(! $optional)
                        ->helperText($optional ? __('app.help.member_plan_optional') : null)
                        ->columnSpan(3),
                    DatePicker::make('start_date')
                        ->visible($hasPlan)
                        ->label(__('app.fields.start_date'))
                        ->native(false)
                        ->suffixIcon('heroicon-m-calendar-days')
                        ->default($today)
                        ->live()
                        ->afterStateUpdated(function (Get $get, Set $set): void {
                            $set('end_date', Helpers::calculateSubscriptionEndDate(
                                self::stringState($get, 'start_date'),
                                self::intState($get, 'plan_id'),
                            ));

                            self::recalculateRenewInvoiceSummary($get, $set);
                        })
                        ->required(),
                    DatePicker::make('end_date')
                        ->visible($hasPlan)
                        ->label(__('app.fields.end_date'))
                        ->native(false)
                        ->suffixIcon('heroicon-m-calendar-days')
                        ->disabled()
                        ->dehydrated()
                        ->default(fn (Get $get): string => Helpers::calculateSubscriptionEndDate(
                            self::stringState($get, 'start_date'),
                            self::intState($get, 'plan_id'),
                        ))
                        ->required(),
                    FreeSubscriptionFields::toggle()
                        ->visible(fn (Get $get): bool => $hasPlan($get) && FreeSubscriptionFields::allowed()),
                    FreeSubscriptionFields::reason(),
                ]),
            Section::make(__('app.resources.invoices.singular'))
                ->visible(fn (Get $get): bool => $hasPlan($get) && ! $get('is_free'))
                ->columns(7)
                ->schema([
                    Group::make()
                        ->columns(2)
                        ->columnSpan(5)
                        ->schema([
                            TextInput::make('paid_amount')
                                ->label(__('app.fields.paid_amount'))
                                ->numeric()
                                ->suffixAction(self::payInFullAction(self::recalculateRenewInvoiceSummary(...)))
                                ->minValue(0)
                                ->debounce(300)
                                ->default(0)
                                ->prefix(Helpers::getCurrencySymbol())
                                ->visible(fn (Get $get): bool => ! PaymentMethod::isOnline(self::stringState($get, 'payment_method')))
                                ->afterStateUpdated(function (Get $get, Set $set): void {
                                    self::recalculateRenewInvoiceSummary($get, $set);
                                }),
                            Radio::make('payment_method')
                                ->label(__('app.fields.payment_method'))
                                ->options(self::paymentMethodOptions())
                                ->default('cash')
                                ->inline()
                                ->inlineLabel(false)
                                ->reactive()
                                ->afterStateUpdated(function (Get $get, Set $set, ?string $state): void {
                                    if (PaymentMethod::isOnline($state)) {
                                        $set('paid_amount', 0);
                                    } elseif ($state === 'cash') {
                                        $set('paid_amount', self::floatState($get, 'total_amount'));
                                    }

                                    self::recalculateRenewInvoiceSummary($get, $set);
                                })
                                ->required(),
                            self::moreInvoiceOptions([
                                self::invoiceNumberField('invoice_date', 'invoice_number'),
                                DatePicker::make('invoice_date')
                                    ->label(__('app.fields.invoice_date'))
                                    ->native(false)
                                    ->suffixIcon('heroicon-m-calendar-days')
                                    ->default($today)
                                    ->live()
                                    ->afterStateUpdated(function (Get $get, Set $set, ?string $state): void {
                                        $set('invoice_number', Helpers::generateLastNumber(
                                            'invoice',
                                            Invoice::class,
                                            $state,
                                        ));

                                        if (blank($get('invoice_due_date'))) {
                                            $set('invoice_due_date', $state);
                                        }
                                    })
                                    ->required(),
                                DatePicker::make('invoice_due_date')
                                    ->label(__('app.fields.due_date'))
                                    ->native(false)
                                    ->suffixIcon('heroicon-m-calendar-days')
                                    ->default($today)
                                    ->required(),
                                Select::make('discount')
                                    ->label(__('app.fields.discount'))
                                    ->options(Helpers::getDiscounts())
                                    ->live()
                                    ->reactive()
                                    ->placeholder(__('app.placeholders.select_discount'))
                                    ->afterStateUpdated(function (Get $get, Set $set): void {
                                        $plan = self::planFromState($get);
                                        $fee = round(Data::float($plan?->amount));
                                        $discountPct = self::intState($get, 'discount') ?? 0;
                                        $discountAmount = round(Helpers::getDiscountAmount($discountPct, $fee));
                                        $set('discount_amount', $discountAmount);

                                        self::recalculateRenewInvoiceSummary($get, $set);
                                    }),
                                TextInput::make('discount_amount')
                                    ->label(__('app.fields.discount_amount'))
                                    ->numeric()
                                    ->minValue(0)
                                    ->maxValue(function (Get $get): float {
                                        $plan = self::planFromState($get);

                                        return round(Data::float($plan?->amount));
                                    })
                                    ->debounce(300)
                                    ->default(0)
                                    ->prefix(Helpers::getCurrencySymbol())
                                    ->afterStateUpdated(function (Get $get, Set $set): void {
                                        self::recalculateRenewInvoiceSummary($get, $set);
                                    }),
                                Textarea::make('discount_note')
                                    ->label(__('app.fields.discount_note'))
                                    ->placeholder(__('app.placeholders.discount_note_renewal_example')),
                            ]),
                        ]),
                    Fieldset::make(__('app.titles.summary'))
                        ->columns(1)
                        ->columnSpan(2)
                        ->schema([
                            TextInput::make('subscription_fee')
                                ->label(__('app.fields.subscription_fee'))
                                ->numeric()
                                ->readOnly()
                                ->disabled()
                                ->dehydrated()
                                ->default(0)
                                ->prefix(Helpers::getCurrencySymbol()),
                            TextInput::make('tax')
                                ->visible(fn (): bool => Helpers::getTaxRate() > 0)
                                ->dehydratedWhenHidden()
                                ->label(fn (): string => __('app.fields.tax_with_rate', ['rate' => Helpers::getTaxRate()]))
                                ->numeric()
                                ->readOnly()
                                ->disabled()
                                ->dehydrated()
                                ->default(0)
                                ->prefix(Helpers::getCurrencySymbol()),
                            TextInput::make('total_amount')
                                ->label(__('app.fields.total_amount'))
                                ->numeric()
                                ->readOnly()
                                ->disabled()
                                ->dehydrated()
                                ->default(0)
                                ->prefix(Helpers::getCurrencySymbol()),
                            TextInput::make('due_amount')
                                ->label(__('app.fields.due_amount'))
                                ->numeric()
                                ->readOnly()
                                ->disabled()
                                ->dehydrated()
                                ->default(0)
                                ->prefix(Helpers::getCurrencySymbol()),
                        ]),
                ]),
        ];
    }

    /**
     * @return array<int, Component>
     */
    public static function renewSchema(Subscription $record): array
    {
        $today = Carbon::today(AppConfig::timezone())->toDateString();
        $defaultStartDate = max(
            $today,
            $record->end_date->copy()->addDay()->toDateString(),
        );

        return [
            Group::make()
                ->columns(5)
                ->schema([
                    Select::make('plan_id')
                        ->label(__('app.fields.plan'))
                        ->options(fn (): array => Plan::query()
                            ->orderBy('name')
                            ->get()
                            ->mapWithKeys(fn (Plan $plan): array => [
                                $plan->id => self::formatPlanOptionLabel($plan),
                            ])
                            ->all())
                        ->searchable()
                        ->default($record->plan_id)
                        ->live()
                        ->afterStateUpdated(function (Get $get, Set $set): void {
                            $set('end_date', Helpers::calculateSubscriptionEndDate(
                                self::stringState($get, 'start_date'),
                                self::intState($get, 'plan_id'),
                            ));

                            $plan = self::planFromState($get);
                            $fee = round(Data::float($plan?->amount));
                            $discountPct = self::intState($get, 'discount') ?? 0;
                            $discountAmount = round(Helpers::getDiscountAmount($discountPct, $fee));
                            $set('discount_amount', $discountAmount);

                            self::recalculateRenewInvoiceSummary($get, $set);
                        })
                        ->required()
                        ->columnSpan(3),
                    DatePicker::make('start_date')
                        ->label(__('app.fields.start_date'))
                        ->native(false)
                        ->suffixIcon('heroicon-m-calendar-days')
                        ->default($defaultStartDate)
                        ->live()
                        ->afterStateUpdated(function (Get $get, Set $set): void {
                            $set('end_date', Helpers::calculateSubscriptionEndDate(
                                self::stringState($get, 'start_date'),
                                self::intState($get, 'plan_id'),
                            ));

                            self::recalculateRenewInvoiceSummary($get, $set);
                        })
                        ->required(),
                    DatePicker::make('end_date')
                        ->label(__('app.fields.end_date'))
                        ->native(false)
                        ->suffixIcon('heroicon-m-calendar-days')
                        ->disabled()
                        ->dehydrated()
                        ->default(fn (Get $get): string => Helpers::calculateSubscriptionEndDate(
                            self::stringState($get, 'start_date'),
                            self::intState($get, 'plan_id'),
                        ))
                        ->required(),
                    FreeSubscriptionFields::toggle()
                        ->visible(fn (): bool => FreeSubscriptionFields::allowed()),
                    FreeSubscriptionFields::reason(),
                ]),
            Section::make(__('app.resources.invoices.singular'))
                ->hidden(fn (Get $get): bool => (bool) $get('is_free'))
                ->columns(7)
                ->schema([
                    Group::make()
                        ->columns(2)
                        ->schema([
                            TextInput::make('paid_amount')
                                ->label(__('app.fields.paid_amount'))
                                ->numeric()
                                ->suffixAction(self::payInFullAction(self::recalculateRenewInvoiceSummary(...)))
                                ->minValue(0)
                                ->debounce(300)
                                ->default(0)
                                ->prefix(Helpers::getCurrencySymbol())
                                ->visible(fn (Get $get): bool => ! PaymentMethod::isOnline(self::stringState($get, 'payment_method')))
                                ->afterStateUpdated(function (Get $get, Set $set): void {
                                    self::recalculateRenewInvoiceSummary($get, $set);
                                }),
                            Radio::make('payment_method')
                                ->label(__('app.fields.payment_method'))
                                ->options(self::paymentMethodOptions())
                                ->default('cash')
                                ->inline()
                                ->inlineLabel(false)
                                ->reactive()
                                ->afterStateUpdated(function (Get $get, Set $set, ?string $state): void {
                                    if (PaymentMethod::isOnline($state)) {
                                        $set('paid_amount', 0);
                                    } elseif ($state === 'cash') {
                                        $set('paid_amount', self::floatState($get, 'total_amount'));
                                    }

                                    self::recalculateRenewInvoiceSummary($get, $set);
                                })
                                ->required(),
                            self::moreInvoiceOptions([
                                self::invoiceNumberField('invoice_date', 'invoice_number'),
                                DatePicker::make('invoice_date')
                                    ->label(__('app.fields.invoice_date'))
                                    ->native(false)
                                    ->suffixIcon('heroicon-m-calendar-days')
                                    ->default($today)
                                    ->live()
                                    ->afterStateUpdated(function (Get $get, Set $set, ?string $state): void {
                                        $set('invoice_number', Helpers::generateLastNumber(
                                            'invoice',
                                            Invoice::class,
                                            $state,
                                        ));

                                        if (blank($get('invoice_due_date'))) {
                                            $set('invoice_due_date', $state);
                                        }
                                    })
                                    ->required(),
                                DatePicker::make('invoice_due_date')
                                    ->label(__('app.fields.due_date'))
                                    ->native(false)
                                    ->suffixIcon('heroicon-m-calendar-days')
                                    ->default($today)
                                    ->required(),
                                Select::make('discount')
                                    ->label(__('app.fields.discount'))
                                    ->options(Helpers::getDiscounts())
                                    ->live()
                                    ->reactive()
                                    ->placeholder(__('app.placeholders.select_discount'))
                                    ->afterStateUpdated(function (Get $get, Set $set): void {
                                        $plan = self::planFromState($get);
                                        $fee = round(Data::float($plan?->amount));
                                        $discountPct = self::intState($get, 'discount') ?? 0;
                                        $discountAmount = round(Helpers::getDiscountAmount($discountPct, $fee));
                                        $set('discount_amount', $discountAmount);

                                        self::recalculateRenewInvoiceSummary($get, $set);
                                    }),
                                TextInput::make('discount_amount')
                                    ->label(__('app.fields.discount_amount'))
                                    ->numeric()
                                    ->minValue(0)
                                    ->maxValue(function (Get $get): float {
                                        $plan = self::planFromState($get);

                                        return round(Data::float($plan?->amount));
                                    })
                                    ->debounce(300)
                                    ->default(0)
                                    ->prefix(Helpers::getCurrencySymbol())
                                    ->afterStateUpdated(function (Get $get, Set $set): void {
                                        self::recalculateRenewInvoiceSummary($get, $set);
                                    }),
                                Textarea::make('discount_note')
                                    ->label(__('app.fields.discount_note'))
                                    ->placeholder(__('app.placeholders.discount_note_renewal_example')),
                            ]),
                        ])->columnSpan(5),
                    Fieldset::make(__('app.titles.summary'))
                        ->columns(1)
                        ->columnSpan(2)
                        ->schema([
                            TextInput::make('subscription_fee')
                                ->label(__('app.fields.subscription_fee'))
                                ->numeric()
                                ->readOnly()
                                ->disabled()
                                ->dehydrated()
                                ->default(function (Get $get): float {
                                    $plan = self::planFromState($get);

                                    return round(Data::float($plan?->amount));
                                })
                                ->prefix(Helpers::getCurrencySymbol()),
                            TextInput::make('tax')
                                ->visible(fn (): bool => Helpers::getTaxRate() > 0)
                                ->dehydratedWhenHidden()
                                ->label(fn (): string => __('app.fields.tax_with_rate', ['rate' => Helpers::getTaxRate()]))
                                ->numeric()
                                ->readOnly()
                                ->disabled()
                                ->dehydrated()
                                ->default(0)
                                ->prefix(Helpers::getCurrencySymbol()),
                            TextInput::make('total_amount')
                                ->label(__('app.fields.total_amount'))
                                ->numeric()
                                ->readOnly()
                                ->disabled()
                                ->dehydrated()
                                ->default(0)
                                ->prefix(Helpers::getCurrencySymbol()),
                            TextInput::make('due_amount')
                                ->label(__('app.fields.due_amount'))
                                ->numeric()
                                ->readOnly()
                                ->disabled()
                                ->dehydrated()
                                ->default(0)
                                ->prefix(Helpers::getCurrencySymbol()),
                        ]),
                ]),
        ];
    }

    /**
     * Handle the subscription renewal process, including creating a new subscription and associated invoice.
     *
     * @param  Subscription  $record  The subscription being renewed
     * @param  array<string, mixed>  $data  The form data for the new subscription and invoice
     */
    public static function handleRenew(Subscription $record, array $data): void
    {
        $result = app(SubscriptionRenewalService::class)->renew($record, [
            'plan_id' => Data::int($data['plan_id'] ?? null),
            'start_date' => Data::string($data['start_date'] ?? null),
            'end_date' => Data::nullableString($data['end_date'] ?? null),
            'is_free' => (bool) ($data['is_free'] ?? false),
            'free_reason' => Data::nullableString($data['free_reason'] ?? null),
            'invoice' => [
                'number' => Data::nullableString($data['invoice_number'] ?? null),
                'date' => Data::nullableString($data['invoice_date'] ?? null),
                'due_date' => Data::nullableString($data['invoice_due_date'] ?? null),
                'payment_method' => Data::nullableString($data['payment_method'] ?? null),
                'discount' => $data['discount'] ?? null,
                'discount_amount' => $data['discount_amount'] ?? null,
                'discount_note' => $data['discount_note'] ?? null,
                'paid_amount' => $data['paid_amount'] ?? null,
            ],
        ]);

        Notification::make()
            ->title(__('app.notifications.subscription_renewed_title'))
            ->body($result['invoice'] === null
                ? __('app.billing.free')
                : __('app.notifications.subscription_renewed_body', ['invoice_number' => (string) $result['invoice']->number]))
            ->success()
            ->send();
    }

    /**
     * Recalculate invoice summary fields (subscription_fee, tax, total_amount, due_amount) based on the selected plan and discount.
     */
    private static function recalculateRenewInvoiceSummary(Get $get, Set $set): void
    {
        $plan = self::planFromState($get);
        $fee = (float) ($plan->amount ?? 0);
        $taxRate = Helpers::getTaxRate() ?: 0;

        self::recalculateInvoiceSummary($get, $set, $fee, $taxRate);
    }

    /**
     * Recalculate invoice summary fields (subscription_fee, tax, total_amount, due_amount).
     */
    private static function recalculateInvoiceSummary(Get $get, Set $set, ?float $fee = null, ?float $taxRate = null): void
    {
        $fee ??= self::floatState($get, 'subscription_fee');
        $taxRate ??= (float) (Helpers::getTaxRate() ?: 0);

        $discountAmount = self::floatState($get, 'discount_amount');
        $paid = self::floatState($get, 'paid_amount');

        $paymentMethod = self::stringState($get, 'payment_method');
        if (PaymentMethod::isOnline($paymentMethod)) {
            $paid = 0;
        }

        $summary = InvoiceCalculator::summary(
            $fee,
            $taxRate,
            $discountAmount,
            $paid,
        );

        $set('subscription_fee', $summary['fee']);
        $set('tax', $summary['tax']);
        $set('discount_amount', $summary['discount_amount']);
        $set('total_amount', $summary['total']);
        $set('paid_amount', $summary['paid']);
        $set('due_amount', $summary['due']);
    }

    /**
     * Format the plan option label for the select input.
     */
    private static function formatPlanOptionLabel(Plan $plan): string
    {
        return sprintf(
            '%s – %s (%s%s | %s)',
            $plan->code,
            $plan->name,
            Helpers::getCurrencySymbol(),
            round((float) $plan->amount),
            __('app.units.days', ['count' => $plan->days]),
        );
    }

    /**
     * Invoice repeater items, keyed by their repeater item key so state can be written back to them.
     *
     * @return array<array-key, array<string, mixed>>
     */
    private static function invoiceItems(Get $get): array
    {
        $items = $get('invoices');

        if (! is_array($items)) {
            return [];
        }

        $normalized = [];

        foreach ($items as $key => $item) {
            if (! is_array($item)) {
                continue;
            }

            $normalized[$key] = Data::map($item);
        }

        return $normalized;
    }

    public static function invoiceNumberField(string $dateField = 'date', string $fieldName = 'number'): TextInput
    {
        return TextInput::make($fieldName)
            ->label(__('app.fields.invoice_number'))
            ->required()
            ->rule(Rule::unique('invoices', 'number'))
            ->default(fn (Get $get): string => self::generatedInvoiceNumber($get, $dateField))
            ->afterStateHydrated(function (TextInput $component, ?string $state, Get $get, Set $set) use ($dateField): void {
                if (filled($state)) {
                    return;
                }

                $set($component->getStatePath(), self::generatedInvoiceNumber($get, $dateField));
            });
    }

    private static function generatedInvoiceNumber(Get $get, string $dateField, ?string $dateOverride = null): string
    {
        return self::generatedInvoiceNumberFromDate(
            $dateOverride ?? self::stringState($get, $dateField),
        );
    }

    private static function generatedInvoiceNumberFromDate(?string $date): string
    {
        return Helpers::generateLastNumber(
            'invoice',
            Invoice::class,
            $date,
        );
    }

    private static function stringState(Get $get, string $path): ?string
    {
        return Data::nullableString($get($path));
    }

    private static function intState(Get $get, string $path): ?int
    {
        $value = $get($path);

        return is_numeric($value) ? (int) $value : null;
    }

    private static function floatState(Get $get, string $path): float
    {
        return Data::float($get($path));
    }

    private static function planFromState(Get $get): ?Plan
    {
        $planId = self::intState($get, 'plan_id');

        return $planId !== null ? Plan::find($planId) : null;
    }
}
