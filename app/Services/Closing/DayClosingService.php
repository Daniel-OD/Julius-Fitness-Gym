<?php

namespace App\Services\Closing;

use App\Models\DayClosing;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class DayClosingService
{
    public function __construct(private DayLedger $ledger) {}

    /**
     * Store the day as it stands. A note is required when something does not add
     * up, and when the day had already been closed.
     */
    public function close(string $date, float $openingCash, float $countedCash, float $zTotal, ?string $note): DayClosing
    {
        return DB::transaction(function () use ($date, $openingCash, $countedCash, $zTotal, $note): DayClosing {
            $totals = $this->ledger->totals($date);
            $note = trim((string) $note);

            $closing = new DayClosing([
                'date' => $date,
                'expected_cash' => $totals['cash'],
                'expected_card' => $totals['card'],
                'expected_other' => $totals['other'],
                'opening_cash' => round($openingCash, 2),
                'counted_cash' => round($countedCash, 2),
                'z_total' => round($zTotal, 2),
                'note' => $note === '' ? null : $note,
                'created_by' => auth()->id(),
            ]);

            if ($note === '' && $this->needsNote($closing)) {
                throw new InvalidArgumentException('A note is required.');
            }

            $closing->save();

            return $closing;
        });
    }

    public function needsNote(DayClosing $closing): bool
    {
        return $closing->cashDifference() !== 0.0
            || $closing->zDifference() !== 0.0
            || $this->latest($closing->date->toDateString()) !== null;
    }

    public function latest(string $date): ?DayClosing
    {
        return DayClosing::query()->with('author')->whereDate('date', $date)->orderByDesc('id')->first();
    }

    /**
     * Whether payments of that day were added, cancelled or removed after it was closed.
     */
    public function changedSince(DayClosing $closing): bool
    {
        $now = $this->ledger->totals($closing->date->toDateString());

        return $now['cash'] !== round($closing->expected_cash, 2)
            || $now['card'] !== round($closing->expected_card, 2)
            || $now['other'] !== round($closing->expected_other, 2);
    }
}
