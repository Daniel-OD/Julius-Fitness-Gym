<?php

use App\Http\Middleware\EnforceFilamentPanelSession;
use App\Http\Middleware\SetAppLocale;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Session\Middleware\StartSession;
use Livewire\Livewire;

it('does not run cookie and session middleware a second time on Livewire updates', function (): void {
    expect(Livewire::getPersistentMiddleware())
        ->not->toContain(EncryptCookies::class)
        ->not->toContain(StartSession::class)
        ->toContain(EnforceFilamentPanelSession::class)
        ->toContain(SetAppLocale::class);
});
