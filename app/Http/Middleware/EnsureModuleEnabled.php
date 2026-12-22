<?php

namespace App\Http\Middleware;

use App\Support\Modules;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Hides a route behind an optional module switch: `module:shop`.
 * With several keys (`module:shop|classes`) any enabled one lets the request through.
 */
class EnsureModuleEnabled
{
    public function handle(Request $request, Closure $next, string ...$modules): Response
    {
        $keys = array_merge(...array_map(fn (string $m): array => explode('|', $m), $modules));

        foreach ($keys as $key) {
            if (Modules::enabled($key)) {
                return $next($request);
            }
        }

        abort(404);
    }
}
