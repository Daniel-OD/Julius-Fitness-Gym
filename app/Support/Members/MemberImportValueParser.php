<?php

namespace App\Support\Members;

use Illuminate\Support\Str;

final class MemberImportValueParser
{
    /**
     * Day-first dates win when both readings are possible. A date that does not exist, or has no four-digit year, is refused.
     */
    public function parseDate(?string $value): ?string
    {
        $value = trim((string) $value);

        if (preg_match('/^(\d{4})([-\/.])(\d{1,2})\2(\d{1,2})(?:[ T]|$)/', $value, $parts) === 1) {
            return $this->existingDate((int) $parts[1], (int) $parts[3], (int) $parts[4]);
        }

        if (preg_match('/^(\d{1,2})([-\/.])(\d{1,2})\2(\d{4})(?:[ T]|$)/', $value, $parts) === 1) {
            [, $first, $separator, $second, $year] = $parts;

            return $this->existingDate((int) $year, (int) $second, (int) $first)
                ?? ($separator === '/' ? $this->existingDate((int) $year, (int) $first, (int) $second) : null);
        }

        if (preg_match('/\d{4}/', $value) !== 1) {
            return null;
        }

        $parsed = date_parse($value);

        if ($parsed['error_count'] > 0 || $parsed['warning_count'] > 0 || $parsed['year'] === false) {
            return null;
        }

        return $this->existingDate($parsed['year'], (int) $parsed['month'], (int) $parsed['day']);
    }

    private function existingDate(int $year, int $month, int $day): ?string
    {
        return checkdate($month, $day, $year)
            ? sprintf('%04d-%02d-%02d', $year, $month, $day)
            : null;
    }

    /**
     * A separator followed by groups of three digits marks thousands: 1.200 and 1,200 are both 1200.
     */
    public function parseAmount(?string $value): ?float
    {
        if (! filled($value)) {
            return null;
        }

        $normalized = Str::of($value)
            ->replaceMatches('/[A-Za-z]+\.?|[^\d.,\-]/', '')
            ->rtrim('.,')
            ->toString();

        $normalized = match (true) {
            preg_match('/^-?[1-9]\d{0,2}(?:\.\d{3})+(?:,\d+)?$/', $normalized) === 1 => str_replace(['.', ','], ['', '.'], $normalized),
            preg_match('/^-?[1-9]\d{0,2}(?:,\d{3})+(?:\.\d+)?$/', $normalized) === 1 => str_replace(',', '', $normalized),
            default => str_replace(',', '.', $normalized),
        };

        return is_numeric($normalized) ? round((float) $normalized, 2) : null;
    }

    public function parseDays(?string $value): ?int
    {
        if (! filled($value)) {
            return null;
        }

        $normalized = Str::of($value)
            ->replace(',', '.')
            ->replaceMatches('/[^\d.]/', '')
            ->toString();

        if ($normalized === '' || ! is_numeric($normalized)) {
            return null;
        }

        $days = (int) round((float) $normalized);

        return $days > 0 ? $days : null;
    }
}
