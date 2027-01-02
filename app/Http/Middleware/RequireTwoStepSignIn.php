<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Filament\Auth\MultiFactor\Http\Middleware\EnsureMultiFactorAuthenticationIsEnabled;
use Illuminate\Http\Request;

/**
 * Sends staff without a code app to the page where they set one up.
 */
class RequireTwoStepSignIn extends EnsureMultiFactorAuthenticationIsEnabled
{
    #[\Override]
    public function handle(Request $request, Closure $next): mixed
    {
        if (! config('auth.staff_two_step_required')) {
            return $next($request);
        }

        $user = $request->user();

        // A temporary password is replaced first. Portal clients only reach a panel for that.
        // An administrator can also excuse a colleague, for a while or until further notice.
        if ($user instanceof User && ($user->must_change_password || $user->isClientOnly() || $user->isTwoStepExempt())) {
            return $next($request);
        }

        return parent::handle($request, $next);
    }
}
