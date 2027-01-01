<?php

namespace App\Http\Middleware;

use App\Models\Member;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Members added at reception never saw the sign-up form, so they accept the
 * privacy policy at their first login, before anything else in the portal.
 */
class EnsurePrivacyAccepted
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, string $portal = 'member'): Response
    {
        $member = $portal === 'client' ? $request->user()?->member : $request->user('member');

        if (! $member instanceof Member || $member->privacy_accepted_at !== null) {
            return $next($request);
        }

        abort_if($request->expectsJson(), 403);

        return redirect()->guest(route("{$portal}.privacy-consent"));
    }
}
