<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\FilamentSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

/**
 * Opens the installed staff app on the signed-in user's own panel.
 *
 * It must not point straight at /staff/login: that page signs out a session
 * locked to the other panel.
 */
class StaffAppController extends Controller
{
    public function __invoke(): RedirectResponse
    {
        $user = Auth::guard('web')->user();

        if (! $user instanceof User) {
            return redirect()->route('filament.admin.auth.login');
        }

        return redirect()->to($user->postLoginUrl(FilamentSession::authenticatedPanelId()));
    }
}
