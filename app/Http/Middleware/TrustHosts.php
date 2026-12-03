<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\AppConfig;
use Illuminate\Http\Middleware\TrustHosts as Middleware;
use Illuminate\Http\Request;

/**
 * Rejects requests for unknown hosts, so a forged Host (or X-Forwarded-Host)
 * header never ends up in generated URLs such as password reset links.
 *
 * Accepted: the host of APP_URL, the TRUSTED_HOSTS list and loopback names.
 */
class TrustHosts extends Middleware
{
    private const array LOOPBACK_HOSTS = ['localhost', '127.0.0.1', '[::1]'];

    /**
     * @return list<string>
     */
    #[\Override]
    public function hosts(): array
    {
        $configured = [
            AppConfig::string('app.url'),
            ...explode(',', AppConfig::string('app.trusted_hosts')),
            ...self::LOOPBACK_HOSTS,
        ];

        $hosts = [];

        foreach ($configured as $value) {
            $host = $this->hostName($value);

            if ($host !== '') {
                $hosts[] = '^'.preg_quote($host).'$';
            }
        }

        return array_values(array_unique($hosts));
    }

    #[\Override]
    public function handle(Request $request, $next)
    {
        return parent::handle($request, function (Request $request) use ($next) {
            // Validation is lazy; force it before anything builds a URL.
            if ($this->shouldSpecifyTrustedHosts()) {
                $request->getHost();
            }

            return $next($request);
        });
    }

    /**
     * Enforced everywhere except local development, where sites are reached
     * through changing names and LAN addresses.
     */
    #[\Override]
    protected function shouldSpecifyTrustedHosts(): bool
    {
        return ! $this->app->environment('local');
    }

    /**
     * Accepts a bare host, host:port or a full URL.
     */
    private function hostName(string $value): string
    {
        $value = trim($value);

        if ($value === '') {
            return '';
        }

        $host = parse_url(str_contains($value, '://') ? $value : '//'.$value, PHP_URL_HOST);

        return is_string($host) ? strtolower($host) : '';
    }
}
