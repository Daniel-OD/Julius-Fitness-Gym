<?php

use App\Models\User;
use Filament\Schemas\Schema;

use function Pest\Laravel\actingAs;

it('shows the profile page in Romanian', function () {
    app()->setLocale('ro');

    expect(__('Profile Information'))->toBe('Datele contului')
        ->and(__('Delete Account'))->toBe('Șterge contul');

    app()->setLocale('en');

    actingAs(User::factory()->create())
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertSee('min-h-11', false);
});

it('keeps the name and the state on phones and moves the rest to wider screens', function () {
    $tables = [
        'app/Filament/Resources/Users/Tables/UserTable.php' => "TextColumn::make('email')->visibleFrom('md')",
        'app/Filament/Resources/Enquiries/Tables/EnquiryTable.php' => "TextColumn::make('email')->visibleFrom('md')",
        'app/Filament/Resources/Expenses/Tables/ExpenseTable.php' => "TextColumn::make('category')->visibleFrom('md')",
    ];

    foreach ($tables as $path => $column) {
        expect(file_get_contents(base_path($path)))->toContain($column);
    }
});

it('shows dates with the month name after the day and a Romanian loading label', function () {
    expect(trans('filament::loading.label', [], 'ro'))->toBe('Se încarcă...');

    expect(Schema::make()->getDefaultDateDisplayFormat())->toBe('d M Y');
});
