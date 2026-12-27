<?php

namespace App\Support;

use Illuminate\Auth\SessionGuard;
use Illuminate\Support\Facades\Auth;

/**
 * Staff (`web`) and members (`member`) share one browser session.
 * Signing one of them out must not sign out the other.
 */
final class GuardSession
{
    private const array OTHER_GUARD = ['web' => 'member', 'member' => 'web'];

    /**
     * Sign one guard out and replace the session, carrying over only what keeps
     * the other guard signed in and the language picked by the visitor.
     *
     * @param  'web'|'member'  $guard
     */
    public static function logout(string $guard): void
    {
        Auth::guard($guard)->logout();

        $otherGuard = self::OTHER_GUARD[$guard];
        $keys = [PublicLocale::SESSION_KEY];

        if (Auth::guard($otherGuard)->check()) {
            $keys[] = self::loginKey($otherGuard);
            $keys[] = "password_hash_{$otherGuard}";

            if ($otherGuard === 'web') {
                $keys[] = FilamentSession::AUTHENTICATED_PANEL_KEY;
            }
        }

        // Read key by key: the panel key uses dot notation, which `only()` does not follow.
        $kept = [];

        foreach ($keys as $key) {
            if (session()->has($key)) {
                $kept[$key] = session()->get($key);
            }
        }

        session()->invalidate();
        session()->put($kept);
        session()->regenerateToken();
    }

    /**
     * The session key under which a session guard remembers who is signed in.
     */
    private static function loginKey(string $guard): string
    {
        $sessionGuard = Auth::guard($guard);
        assert($sessionGuard instanceof SessionGuard);

        return $sessionGuard->getName();
    }
}
