<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Times were stored in UTC; the application now reads and writes Romanian time.
 * Every stored moment moves once, with the offset that applied on its own day.
 * Plain dates (start, end, invoice date) are days, not moments, and stay as they are.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->convert('UTC', 'Europe/Bucharest');
    }

    public function down(): void
    {
        $this->convert('Europe/Bucharest', 'UTC');
    }

    private function convert(string $from, string $to): void
    {
        DB::transaction(function () use ($from, $to): void {
            foreach (Schema::getTables(Schema::getCurrentSchemaName()) as $table) {
                $this->convertTable($table['name'], $from, $to);
            }
        });
    }

    private function convertTable(string $table, string $from, string $to): void
    {
        $columns = collect(Schema::getColumns($table));
        $moments = $columns->whereIn('type_name', ['datetime', 'timestamp'])->pluck('name')->all();
        $key = $columns->pluck('name')->intersect(['id', 'email'])->sortByDesc(fn (string $name): bool => $name === 'id')->first();

        if ($moments === [] || $key === null) {
            return;
        }

        DB::table($table)->select([$key, ...$moments])->orderBy($key)->chunk(500, function ($rows) use ($table, $key, $moments, $from, $to): void {
            foreach ($rows as $row) {
                $changes = [];

                foreach ($moments as $column) {
                    if (filled($row->{$column})) {
                        $changes[$column] = Carbon::parse($row->{$column}, $from)->setTimezone($to)->format('Y-m-d H:i:s');
                    }
                }

                if ($changes !== []) {
                    DB::table($table)->where($key, $row->{$key})->update($changes);
                }
            }
        });
    }
};
