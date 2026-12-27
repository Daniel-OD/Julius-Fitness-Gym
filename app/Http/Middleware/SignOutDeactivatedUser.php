<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\GuardSession;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ends the web session of a staff or client account that has been deactivated.
 */
class SignOutDeactivatedUser
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('web')->user();

        if ($user instanceof User && $user->isDeactivated()) {
            GuardSession::logout('web');

            return redirect()->route('filament.admin.auth.login');
        }

        return $next($request);
    }
}
