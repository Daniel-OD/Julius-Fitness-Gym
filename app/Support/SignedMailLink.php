<?php

namespace App\Support;

use DateTimeInterface;
use Illuminate\Support\Facades\URL;

/**
 * Signed links that grant account access by email.
 *
 * The host always comes from APP_URL, never from the request, so a forged Host
 * header cannot redirect the link elsewhere. Verify with `signed:relative`.
 */
final class SignedMailLink
{
    /**
     * @param  array<string, mixed>  $parameters
     * @return non-empty-string
     */
    public static function temporary(string $route, DateTimeInterface $expiration, array $parameters): string
    {
        return rtrim((string) config('app.url'), '/')
            .'/'.ltrim(URL::temporarySignedRoute($route, $expiration, $parameters, absolute: false), '/');
    }
}
