<?php

use App\Enums\MemberImportField;
use App\Enums\Status;
use App\Models\Member;
use App\Models\Plan;
use App\Models\Subscription;
use App\Services\Members\MemberImportColumnMapper;
use App\Services\Members\MemberImportService;
use App\Services\Members\MemberImportSpreadsheetReader;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;

uses(RefreshDatabase::class);

/**
 * @param  array<string, list<list<mixed>>>  $sheets
 */
function memberImportWorkbook(array $sheets): string
{
    $path = storage_path('framework/testing/member-import-multi-sheet.xlsx');
    File::ensureDirectoryExists(dirname($path));

    $dateStyle = (new Style)->setFormat('dd/mm/yyyy');
    $writer = new Writer;
    $writer->openToFile($path);
    $first = true;

    foreach ($sheets as $name => $rows) {
        $sheet = $first ? $writer->getCurrentSheet() : $writer->addNewSheetAndMakeItCurrent();
        $sheet->setName($name);
        $first = false;

        foreach ($rows as $row) {
            $writer->addRow(new Row(array_map(
                fn (mixed $value): Cell => Cell::fromValue($value, $value instanceof DateTimeInterface ? $dateStyle : null),
                $row,
            )));
        }
    }

    $writer->close();

    return $path;
}

/**
 * @return list<array<string, mixed>>
 */
function memberImportWorkbookRows(string $path): array
{
    $reader = app(MemberImportSpreadsheetReader::class);
    $dataset = $reader->read($path, 'xlsx');
    $mapping = app(MemberImportColumnMapper::class)->suggest($reader->headersFromFirstRow($dataset, true));

    return app(MemberImportService::class)->buildMappedRows($dataset, true, $mapping);
}

function monthlyWorkbook(): string
{
    $header = ['Nume', 'Pret', 'Data start', 'Data stop'];

    return memberImportWorkbook([
        'FEBRUARIE' => [$header, ['Ana Pop', 150, new DateTimeImmutable('2022-02-01'), new DateTimeImmutable('2022-03-02')]],
        'MARTIE' => [$header, ['ana  pop ', 150, new DateTimeImmutable('2022-03-03'), new DateTimeImmutable('2022-04-02')]],
    ]);
}

it('keeps excel date cells', function (): void {
    $rows = memberImportWorkbookRows(monthlyWorkbook());

    expect($rows[0]['subscription_start'])->toBe('2022-02-01')
        ->and($rows[0]['subscription_end'])->toBe('2022-03-02');
});

it('maps the "Data stop" header to the subscription end', function (): void {
    expect(app(MemberImportColumnMapper::class)->suggest(['Data stop'])[0])
        ->toBe(MemberImportField::SubscriptionEnd->value);
});

it('reads every sheet that shares the header row', function (): void {
    $rows = memberImportWorkbookRows(monthlyWorkbook());

    expect($rows)->toHaveCount(2)
        ->and($rows[1]['sheet'])->toBe('MARTIE')
        ->and($rows[1]['row_number'])->toBe(2);
});

it('reports sheets with a different header row as skipped', function (): void {
    $path = memberImportWorkbook([
        'Membri' => [['Nume', 'Pret'], ['Ana Pop', 150]],
        'Totaluri' => [['Luna', 'Total'], ['Februarie', 150]],
    ]);

    $dataset = app(MemberImportSpreadsheetReader::class)->read($path, 'xlsx');

    expect($dataset->rows)->toHaveCount(2)
        ->and($dataset->skippedSheets)->toBe(['Totaluri']);
});

it('attaches each month to the same member as subscription history', function (): void {
    $result = app(MemberImportService::class)->importChunk(memberImportWorkbookRows(monthlyWorkbook()), 0, 'skip');

    expect($result->imported)->toBe(1)
        ->and($result->subscriptionsCreated)->toBe(2)
        ->and(Member::query()->count())->toBe(1)
        ->and(Subscription::query()->where('status', Status::Expired->value)->count())->toBe(2);
});

it('does not merge namesakes with different phone numbers', function (): void {
    $rows = [
        ['row_number' => 2, 'name' => 'Ana Pop', 'contact' => '0711111111'],
        ['row_number' => 3, 'name' => 'Ana Pop', 'contact' => '0722222222'],
    ];

    app(MemberImportService::class)->importChunk($rows, 0, 'skip');

    expect(Member::query()->count())->toBe(2);
});

it('reuses and names plans correctly when one price has several durations', function (): void {
    $rows = [];

    foreach ([29, 15, 14, 29, 15, 14] as $index => $days) {
        $rows[] = ['row_number' => $index + 2, 'name' => "Member {$index}", 'plan_amount' => '150', 'plan_days' => (string) $days];
    }

    $result = app(MemberImportService::class)->importChunk($rows, 0, 'skip');

    expect($result->failed)->toBe(0)
        ->and($result->subscriptionsCreated)->toBe(6)
        ->and(Plan::query()->count())->toBe(3);
});

it('rejects a placeholder such as "X" instead of reading it as today', function (): void {
    $row = ['row_number' => 17, 'name' => 'Ana Pop', 'plan_amount' => '100', 'subscription_start' => 'X'];

    $analysis = app(MemberImportService::class)->analyze([$row]);

    expect($analysis->rowErrors[0]['message'] ?? null)->toBe(__('app.settings.import.errors.invalid_subscription_start'));
});
