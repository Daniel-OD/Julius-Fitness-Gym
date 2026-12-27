<?php

namespace App\Filament\Resources\Subscriptions\Schemas;

use App\Models\User;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;

/**
 * The "free subscription" switch and its reason, offered to administrators only.
 */
final class FreeSubscriptionFields
{
    public static function allowed(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->isAdministrator();
    }

    public static function toggle(): Toggle
    {
        return Toggle::make('is_free')
            ->label(__('app.fields.is_free'))
            ->helperText(__('app.help.is_free'))
            ->live()
            ->columnSpanFull();
    }

    public static function reason(): TextInput
    {
        return TextInput::make('free_reason')
            ->label(__('app.fields.free_reason'))
            ->placeholder(__('app.placeholders.free_reason'))
            ->maxLength(255)
            ->required()
            ->visible(fn (Get $get): bool => self::allowed() && (bool) $get('is_free'))
            ->columnSpanFull();
    }
}
