<?php

namespace App\Support\Members;

/**
 * Parsed spreadsheet contents for member import.
 */
final readonly class MemberImportDataset
{
    /**
     * @param  list<string>  $headers  Column labels (from file or generated).
     * @param  list<list<string|null>>  $rows  Data rows (excluding header row when applicable).
     * @param  list<array{sheet: string, row: int}>  $origins  Source sheet and row of each entry in $rows.
     * @param  list<string>  $skippedSheets  Sheets left out because their header row differs.
     */
    public function __construct(
        public array $headers,
        public array $rows,
        public array $origins = [],
        public array $skippedSheets = [],
    ) {}

    public function columnCount(): int
    {
        return count($this->headers);
    }
}
