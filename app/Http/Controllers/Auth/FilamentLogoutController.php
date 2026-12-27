<?php

namespace App\Http\Controllers\Auth;

use App\Support\GuardSession;
use Filament\Auth\Http\Controllers\LogoutController;
use Filament\Auth\Http\Responses\Contracts\LogoutResponse;

/**
 * Filament's panel logout, without ending a member session in the same browser.
 */
class FilamentLogoutController extends LogoutController
{
    #[\Override]
    public function __invoke(): LogoutResponse
    {
        GuardSession::logout('web');

        return app(LogoutResponse::class);
    }
}
