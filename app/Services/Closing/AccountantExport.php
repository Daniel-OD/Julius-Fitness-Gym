<?php

namespace App\Services\Closing;

use App\Models\DayClosing;
use App\Support\AppConfig;
use Carbon\CarbonImmutable;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * One file for the accountant: every movement of the period, then the daily closings.
 * Semicolons and a byte-order mark, so Excel opens it with Romanian settings.
 */
class AccountantExport
{
    public function __construct(private DayLedger $ledger) {}

    public function download(string $from, string $to): StreamedResponse
    {
        return response()->streamDownload(
            function () use ($from, $to): void {
                echo $this->csv($from, $to);
            },
            "contabil-{$from}-{$to}.csv",
            ['Content-Type' => 'text/csv; charset=UTF-8'],
        );
    }

    public function csv(string $from, string $to): string
    {
        $handle = fopen('php://temp', 'r+');
        fwrite($handle, "\u{FEFF}");
        $timezone = AppConfig::timezone();

        $this->row($handle, array_map(
            fn (string $key): string => __("app.closing.columns.{$key}"),
            ['date', 'time', 'kind', 'details', 'client', 'amount', 'method', 'invoice', 'note', 'user'],
        ));

        foreach ($this->ledger->entries($from, $to) as $entry) {
            $at = $entry['at']->setTimezone($timezone);

            $this->row($handle, [
                $at->format('d.m.Y'),
                $at->format('H:i'),
                __("app.closing.kinds.{$entry['kind']}"),
                $entry['details'],
                $entry['client'],
                $this->amount($entry['amount']),
                $entry['method'] === '' ? '' : __("app.options.payment_method.{$entry['method']}"),
                $entry['invoice'],
                $entry['note'],
                $entry['user'],
            ]);
        }

        $this->row($handle, []);
        $this->row($handle, [__('app.products.movements')]);
        $this->row($handle, array_map(
            fn (string $key): string => __("app.closing.columns.{$key}"),
            ['date', 'time', 'kind', 'details', 'quantity', 'stock_after', 'note', 'user'],
        ));

        foreach ($this->ledger->stockMovements($from, $to) as $movement) {
            $at = CarbonImmutable::parse($movement->created_at)->setTimezone($timezone);

            $this->row($handle, [
                $at->format('d.m.Y'),
                $at->format('H:i'),
                $movement->type->getLabel(),
                (string) $movement->product?->name,
                (string) $movement->quantity,
                (string) $movement->stock_after,
                (string) $movement->note,
                (string) $movement->author?->name,
            ]);
        }

        $this->row($handle, []);
        $this->row($handle, [__('app.closing.history')]);
        $this->row($handle, array_map(
            fn (string $key): string => __("app.closing.columns.{$key}"),
            ['date', 'expected_cash', 'expected_card', 'expected_other', 'opening', 'counted', 'cash_difference', 'z_total', 'z_difference', 'note', 'user', 'closed_at'],
        ));

        DayClosing::query()->with('author')
            ->whereDate('date', '>=', $from)
            ->whereDate('date', '<=', $to)
            ->orderBy('date')->orderBy('id')
            ->get()
            ->each(fn (DayClosing $closing) => $this->row($handle, [
                $closing->date->format('d.m.Y'),
                $this->amount($closing->expected_cash),
                $this->amount($closing->expected_card),
                $this->amount($closing->expected_other),
                $this->amount($closing->opening_cash),
                $this->amount($closing->counted_cash),
                $this->amount($closing->cashDifference()),
                $this->amount($closing->z_total),
                $this->amount($closing->zDifference()),
                (string) $closing->note,
                (string) $closing->author?->name,
                (string) $closing->created_at?->setTimezone($timezone)->format('d.m.Y H:i'),
            ]));

        rewind($handle);
        $csv = (string) stream_get_contents($handle);
        fclose($handle);

        return $csv;
    }

    private function amount(float $value): string
    {
        return number_format($value, 2, ',', '');
    }

    /**
     * @param  resource  $handle
     * @param  list<string>  $cells
     */
    private function row($handle, array $cells): void
    {
        // A cell starting like a formula would be run by Excel; negative amounts stay numbers.
        $cells = array_map(
            fn (string $cell): string => preg_match('/^(?![-+]?\d+(,\d+)?$)[=+\-@\t\r]/', $cell) === 1 ? "'".$cell : $cell,
            $cells,
        );

        fputcsv($handle, $cells, separator: ';', escape: '');
    }
}
