<?php

namespace App\Http\Responses\Filament;

use App\Models\User;
use App\Support\FilamentSession;
use Filament\Auth\Http\Responses\Contracts\LoginResponse as Responsable;
use Filament\Facades\Filament;
use Illuminate\Http\RedirectResponse;
use Livewire\Features\SupportRedirects\Redirector;

class LoginResponse implements Responsable
{
    public function toResponse($request): RedirectResponse|Redirector
    {
        $user = Filament::auth()->user();

        if ($user instanceof User) {
            $panelId = $user->postLoginPanelId(Filament::getCurrentPanel()?->getId());
            FilamentSession::lockToPanel($panelId);

            // An intended panel URL would only be refused, so clients go straight to their own page.
            if ($user->isClientOnly()) {
                return redirect()->to($user->postLoginUrl($panelId));
            }

            return redirect()->intended(Filament::getPanel($panelId)->getUrl());
        }

        return redirect()->intended(Filament::getUrl());
    }
}
