<?php

use App\Services\Members\MemberImportSpreadsheetReader;
use App\Support\Members\MemberImportValueParser;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;

it('does not take the decimals of a numeric Excel cell for thousands', function (int|float|string $cell, float $expected): void {
    $path = storage_path('framework/testing/member-import-numeric-amount.xlsx');
    @mkdir(dirname($path), 0755, true);

    $writer = new Writer;
    $writer->openToFile($path);
    $writer->addRow(Row::fromValues([$cell]));
    $writer->close();

    try {
        $value = app(MemberImportSpreadsheetReader::class)->read($path, 'xlsx')->rows[0][0];
    } finally {
        @unlink($path);
    }

    expect((new MemberImportValueParser)->parseAmount($value))->toBe($expected);
})->with([
    'number with three decimals' => [142.025, 142.03],
    'number with two decimals' => [149.55, 149.55],
    'whole number' => [1200, 1200.0],
    'text with a thousands separator' => ['1.200', 1200.0],
]);
