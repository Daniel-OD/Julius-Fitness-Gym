<?php

namespace App\Filament\Auth;

use Filament\Auth\Pages\EditProfile;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Arr;

/**
 * Where staff change the phone with their codes or make new recovery codes.
 */
class TwoStepSettings extends EditProfile
{
    #[\Override]
    public static function getLabel(): string
    {
        return __('app.two_step.title');
    }

    #[\Override]
    public function getTitle(): string|Htmlable
    {
        return static::getLabel();
    }

    #[\Override]
    public function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    #[\Override]
    public function content(Schema $schema): Schema
    {
        return $schema->components(Arr::wrap($this->getMultiFactorAuthenticationContentComponent()));
    }
}
