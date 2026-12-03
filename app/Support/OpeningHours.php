<?php

namespace App\Support;

use App\Helpers\Helpers;

/**
 * Opening hours shown on the public home page, editable in Settings.
 */
final class OpeningHours
{
    /**
     * Settings keys in the order of the rows in public.schedule.rows.
     *
     * @var array<string, string>
     */
    public const array DEFAULTS = [
        'weekdays' => '06:00 – 23:00',
        'saturday' => '08:00 – 20:00',
        'sunday' => '08:00 – 18:00',
    ];

    /**
     * Configured hours, falling back to the default for any blank entry.
     *
     * @return array<string, string>
     */
    public static function current(): array
    {
        $configured = data_get(Helpers::getSettings(), 'general.opening_hours');
        $hours = [];

        foreach (self::DEFAULTS as $key => $default) {
            $value = is_array($configured) ? ($configured[$key] ?? null) : null;
            $hours[$key] = is_string($value) && trim($value) !== '' ? trim($value) : $default;
        }

        return $hours;
    }

    /**
     * @return list<array{days: string, hours: string, note: string}>
     */
    public static function rows(): array
    {
        /** @var list<array{days: string, note: string}> $labels */
        $labels = trans('public.schedule.rows');
        $hours = array_values(self::current());
        $rows = [];

        foreach ($labels as $index => $label) {
            $rows[] = [
                'days' => $label['days'],
                'hours' => $hours[$index] ?? '',
                'note' => $label['note'],
            ];
        }

        return $rows;
    }
}
