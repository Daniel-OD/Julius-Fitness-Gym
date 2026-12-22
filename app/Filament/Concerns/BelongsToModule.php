<?php

namespace App\Filament\Concerns;

use App\Support\Modules;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Illuminate\Support\Arr;

/**
 * Ties a Filament resource to an optional module. While the module is off the
 * resource has no menu entry and every one of its pages answers 404.
 */
trait BelongsToModule
{
    abstract public static function module(): string;

    public static function canAccess(): bool
    {
        return Modules::enabled(static::module()) && parent::canAccess();
    }

    /**
     * @return array<int, NavigationItem>
     */
    public static function getNavigationItems(): array
    {
        return Modules::enabled(static::module()) ? parent::getNavigationItems() : [];
    }

    /**
     * @return string | array<string>
     */
    public static function getRouteMiddleware(Panel $panel): string|array
    {
        return [...Arr::wrap(parent::getRouteMiddleware($panel)), 'module:'.static::module()];
    }
}
