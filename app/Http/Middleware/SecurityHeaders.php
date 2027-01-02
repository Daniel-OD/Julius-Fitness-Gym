<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tells browsers to load code only from this site. Cloudflare sends the HTTPS rule (HSTS).
 */
class SecurityHeaders
{
    /**
     * Livewire and Alpine evaluate expressions written in the page, so inline
     * scripts and eval stay allowed; scripts from any other site do not.
     *
     * @var array<string, string>
     */
    private const array CONTENT_SECURITY_POLICY = [
        'default-src' => "'self'",
        'script-src' => "'self' 'unsafe-inline' 'unsafe-eval'",
        'style-src' => "'self' 'unsafe-inline' https://fonts.googleapis.com https://fonts.bunny.net",
        'font-src' => "'self' data: https://fonts.gstatic.com https://fonts.bunny.net",
        'img-src' => "'self' data: blob:",
        'media-src' => "'self' blob:",
        'connect-src' => "'self' data: blob:",
        'worker-src' => "'self' blob:",
        'frame-src' => "'self' blob:",
        'frame-ancestors' => "'self'",
        'form-action' => "'self'",
        'base-uri' => "'self'",
        'object-src' => "'none'",
    ];

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        // The Vite dev server runs on another port, which the policy would block.
        if ($this->isHtml($response) && ! Vite::isRunningHot()) {
            $response->headers->set('Content-Security-Policy', self::policy());
        }

        return $response;
    }

    public static function policy(): string
    {
        return implode('; ', array_map(
            fn (string $directive, string $sources): string => "{$directive} {$sources}",
            array_keys(self::CONTENT_SECURITY_POLICY),
            self::CONTENT_SECURITY_POLICY,
        ));
    }

    private function isHtml(Response $response): bool
    {
        return str_starts_with((string) $response->headers->get('Content-Type'), 'text/html');
    }
}
