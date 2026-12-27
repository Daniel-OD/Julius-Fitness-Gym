<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Initials avatar built on the server, so that no name leaves the application.
 */
final class InitialsAvatar
{
    public static function url(?string $name, string $background = '#000000'): string
    {
        $initials = Str::of(html_entity_decode((string) $name, ENT_QUOTES, 'UTF-8'))
            ->squish()
            ->explode(' ')
            ->filter()
            ->take(2)
            ->map(fn (string $word): string => mb_strtoupper(mb_substr($word, 0, 1)))
            ->implode('');

        $svg = sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect width="64" height="64" fill="%s"/><text x="32" y="32" dy=".35em" fill="#fff" font-family="sans-serif" font-size="26" font-weight="600" text-anchor="middle">%s</text></svg>',
            $background,
            htmlspecialchars($initials, ENT_XML1 | ENT_QUOTES, 'UTF-8'),
        );

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
