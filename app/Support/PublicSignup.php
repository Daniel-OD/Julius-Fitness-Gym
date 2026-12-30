<?php

namespace App\Support;

/**
 * Online sign-up and the privacy page stay closed on the live site until the
 * GDPR text is final. `PUBLIC_SIGNUP=true|false` overrides the per-host default.
 */
class PublicSignup
{
    /** @var list<string> */
    private const array CLOSED_HOSTS = ['juliusgym.ro', 'www.juliusgym.ro'];

    public static function open(): bool
    {
        $override = config('app.public_signup');

        if ($override !== null) {
            return filter_var($override, FILTER_VALIDATE_BOOLEAN);
        }

        $hosts = [
            strtolower(request()->getHost()),
            strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST)),
        ];

        return array_intersect($hosts, self::CLOSED_HOSTS) === [];
    }
}
