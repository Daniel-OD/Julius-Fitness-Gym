<?php

use App\Helpers\Helpers;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;

beforeEach(function (): void {
    app()->setLocale('ro');
});

it('shows built-in expense categories in Romanian and keeps their keys', function (): void {
    expect(Helpers::getExpenseCategoryOptions())->toMatchArray([
        'supplies' => 'Consumabile',
        'payroll' => 'Salarii',
    ])
        ->and(Helpers::getExpenseCategoryLabel('Equipment'))->toBe('Echipamente')
        ->and(Helpers::getExpenseCategoryLabel('Curățenie'))->toBe('Curățenie');
});

it('translates default email subjects but keeps the ones the gym wrote', function (): void {
    expect(Helpers::emailSubjectTemplate('Payment received - {invoice_number}', 'receipt'))->toBe('Plată primită - {invoice_number}')
        ->and(Helpers::emailSubjectTemplate('Mulțumim! {invoice_number}', 'receipt'))->toBe('Mulțumim! {invoice_number}');
});

it('explains a missing field in Romanian', function (): void {
    expect(validator([], ['name' => 'required'])->errors()->first('name'))
        ->toBe('Câmpul nume este obligatoriu.');
});

it('writes dates as day.month.year in date fields', function (): void {
    $date = DatePicker::make('date');
    $moment = DateTimePicker::make('moment');

    expect($date->isNative())->toBeFalse()
        ->and($date->getDisplayFormat())->toBe('d.m.Y')
        ->and($moment->isNative())->toBeFalse()
        ->and($moment->getDisplayFormat())->toBe('d.m.Y H:i');
});

it('has a Romanian message for every English validation rule', function (): void {
    $english = require base_path('vendor/laravel/framework/src/Illuminate/Translation/lang/en/validation.php');
    $romanian = require resource_path('lang/ro/validation.php');

    expect(array_diff(array_keys($english), array_keys($romanian), ['custom']))->toBeEmpty();
});

it('names the interested-people menu in plain Romanian', function (): void {
    expect(__('app.navigation.groups.sales'))->toBe('Clienți interesați')
        ->and(__('app.resources.follow_ups.plural'))->toBe('De contactat');
});
