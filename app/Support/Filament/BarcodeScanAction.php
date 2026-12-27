<?php

namespace App\Support\Filament;

use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;

/**
 * Camera button on a text field: reads a barcode and puts it in the field.
 */
final class BarcodeScanAction
{
    public static function make(): Action
    {
        return Action::make('scanBarcode')
            ->label(__('app.products.scan'))
            ->icon('heroicon-o-camera')
            ->alpineClickHandler(fn (TextInput $component): string => sprintf(
                "window.scanBarcode().then(code => code && \$wire.set('%s', code))",
                $component->getStatePath(),
            ));
    }
}
