<?php

namespace App\Services\Members;

use App\Support\Members\MemberImportDataset;
use DateTimeInterface;
use InvalidArgumentException;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Reader\CSV\Options as CsvOptions;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\ReaderInterface;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use OpenSpout\Reader\XLSX\Sheet as XlsxSheet;

class MemberImportSpreadsheetReader
{
    public const MAX_FILE_BYTES = 10 * 1024 * 1024;

    public const MAX_ROWS = 5000;

    /**
     * @return list<string>
     */
    public static function allowedExtensions(): array
    {
        return ['csv', 'xlsx', 'xls'];
    }

    public function read(string $path, string $extension): MemberImportDataset
    {
        $extension = strtolower($extension);

        if ($extension === 'xls') {
            throw new InvalidArgumentException(__('app.settings.import.errors.xls_unsupported'));
        }

        if (! in_array($extension, ['csv', 'xlsx'], true)) {
            throw new InvalidArgumentException(__('app.settings.import.errors.invalid_format'));
        }

        $reader = $this->createReader($extension);
        $reader->open($path);

        try {
            $rawRows = [];
            $origins = [];
            $skippedSheets = [];
            $firstRow = null;

            foreach ($reader->getSheetIterator() as $sheet) {
                $rowNumber = 0;
                $isFirstSheetRow = true;

                foreach ($sheet->getRowIterator() as $row) {
                    $rowNumber++;
                    $cells = array_map(
                        fn (Cell $cell): string => $this->cellValue($cell),
                        array_values($row->getCells()),
                    );

                    if (! $this->rowHasContent($cells)) {
                        continue;
                    }

                    if ($isFirstSheetRow) {
                        $isFirstSheetRow = false;

                        if ($firstRow === null) {
                            $firstRow = $this->headerKey($cells);
                        } elseif ($this->headerKey($cells) === $firstRow) {
                            continue;
                        } else {
                            $skippedSheets[] = $sheet->getName();

                            break;
                        }
                    }

                    $rawRows[] = $cells;
                    $origins[] = [
                        'sheet' => $sheet instanceof XlsxSheet ? $sheet->getName() : '',
                        'row' => $rowNumber,
                    ];

                    if (count($rawRows) > self::MAX_ROWS) {
                        throw new InvalidArgumentException(__('app.settings.import.errors.too_many_rows', [
                            'max' => self::MAX_ROWS,
                        ]));
                    }
                }
            }
        } finally {
            $reader->close();
        }

        if ($rawRows === []) {
            throw new InvalidArgumentException(__('app.settings.import.errors.empty_file'));
        }

        $columnCount = max(array_map(count(...), $rawRows));
        $headers = [];

        for ($index = 0; $index < $columnCount; $index++) {
            $headers[] = __('app.settings.import.default_column', ['number' => $index + 1]);
        }

        return new MemberImportDataset($headers, $rawRows, $origins, $skippedSheets);
    }

    /**
     * @return list<string>
     */
    public function headersFromFirstRow(MemberImportDataset $dataset, bool $hasHeader): array
    {
        if (! $hasHeader || $dataset->rows === []) {
            return $dataset->headers;
        }

        $first = $dataset->rows[0];
        $headers = [];

        foreach ($dataset->headers as $index => $fallback) {
            $headers[] = filled($first[$index] ?? null)
                ? (string) $first[$index]
                : $fallback;
        }

        return $headers;
    }

    /**
     * @return list<list<string|null>>
     */
    public function dataRows(MemberImportDataset $dataset, bool $hasHeader): array
    {
        if (! $hasHeader) {
            return $dataset->rows;
        }

        return array_slice($dataset->rows, 1);
    }

    private function cellValue(Cell $cell): string
    {
        $value = $cell->getValue();

        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        if (is_float($value) && preg_match('/\.\d{3}$/', (string) $value) === 1) {
            return $value.'0'; // three decimals would read as thousands: 142.025 is not 142025
        }

        return is_string($value) || is_numeric($value) ? trim((string) $value) : '';
    }

    /**
     * Comparable form of a header row, ignoring case and trailing empty cells.
     *
     * @param  list<string>  $cells
     */
    private function headerKey(array $cells): string
    {
        return rtrim(implode('|', array_map(mb_strtolower(...), $cells)), '|');
    }

    private function createReader(string $extension): ReaderInterface
    {
        if ($extension === 'csv') {
            $options = new CsvOptions;
            $options->ENCODING = 'UTF-8';

            return new CsvReader($options);
        }

        return new XlsxReader;
    }

    /**
     * @param  list<string>  $cells
     */
    private function rowHasContent(array $cells): bool
    {
        return array_any($cells, fn ($cell): bool => filled($cell));
    }
}
