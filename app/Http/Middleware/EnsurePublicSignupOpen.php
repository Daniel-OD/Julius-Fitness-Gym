<?php

namespace App\Http\Middleware;

use App\Support\PublicSignup;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePublicSignupOpen
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! PublicSignup::open()) {
            abort_unless($request->isMethod('GET'), 404);

            return redirect()->route('member.login');
        }

        return $next($request);
    }
}
