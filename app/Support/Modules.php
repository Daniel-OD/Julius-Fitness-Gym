<?php

namespace App\Support;

use App\Helpers\Helpers;

/**
 * Optional gym modules that the owner can switch on or off in Settings.
 */
final class Modules
{
    public const array KEYS = ['hr', 'shop', 'fitness', 'classes', 'leads'];

    public static function enabled(string $key): bool
    {
        if (! in_array($key, self::KEYS, true)) {
            return false;
        }

        $settings = Helpers::getSettings();
        $modules = is_array($settings['modules'] ?? null) ? $settings['modules'] : [];
        $value = $modules[$key] ?? null;

        if ($value === null) {
            return (bool) config('modules.default_enabled', false);
        }

        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * @return array<string, bool>
     */
    public static function all(): array
    {
        $states = [];

        foreach (self::KEYS as $key) {
            $states[$key] = self::enabled($key);
        }

        return $states;
    }
}
