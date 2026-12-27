<?php

namespace App\Support\Filament;

use App\Support\InitialsAvatar;
use Filament\AvatarProviders\Contracts\AvatarProvider;
use Filament\Facades\Filament;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

/**
 * Replaces Filament's default provider, which sends names to ui-avatars.com.
 */
class InitialsAvatarProvider implements AvatarProvider
{
    public function get(Model|Authenticatable $record): string
    {
        return InitialsAvatar::url(Filament::getNameForDefaultAvatar($record));
    }
}
