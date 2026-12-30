<?php

namespace App\Filament\Auth;

use App\Models\User;
use App\Support\FilamentSession;
use App\Support\GuardSession;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Facades\Filament;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Support\Htmlable;

class Login extends BaseLogin
{
    public const RELAXED_PANEL_ACCESS_ATTRIBUTE = 'filament.relaxed_panel_access';

    #[\Override]
    public function mount(): void
    {
        $currentPanelId = Filament::getCurrentPanel()?->getId();

        if (Filament::auth()->check()) {
            $lockedPanelId = FilamentSession::authenticatedPanelId();

            if ($lockedPanelId === $currentPanelId) {
                redirect()->intended($this->intendedUrlFor(Filament::auth()->user()));

                return;
            }

            $this->logoutPreviousSession();
        }

        $this->form->fill();
    }

    #[\Override]
    public function getTitle(): string
    {
        return __('app.team_login.title');
    }

    #[\Override]
    public function getHeading(): string|Htmlable|null
    {
        return filled($this->userUndertakingMultiFactorAuthentication) ? parent::getHeading() : __('app.team_login.title');
    }

    #[\Override]
    public function getSubheading(): string|Htmlable|null
    {
        return filled($this->userUndertakingMultiFactorAuthentication) ? parent::getSubheading() : __('app.team_login.subtitle');
    }

    protected function logoutPreviousSession(): void
    {
        GuardSession::logout('web');
    }

    #[\Override]
    public function authenticate(): ?LoginResponse
    {
        request()->attributes->set(self::RELAXED_PANEL_ACCESS_ATTRIBUTE, true);

        try {
            return parent::authenticate();
        } finally {
            request()->attributes->remove(self::RELAXED_PANEL_ACCESS_ATTRIBUTE);
        }
    }

    public function intendedUrlFor(?Authenticatable $user): string
    {
        if ($user instanceof User) {
            return $user->postLoginUrl(Filament::getCurrentPanel()?->getId());
        }

        return Filament::getUrl();
    }
}
