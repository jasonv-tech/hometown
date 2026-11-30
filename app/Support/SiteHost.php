<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Http\Request;

/**
 * The site's address, and the ones it answered on before. APP_URL names the current one; a page asked
 * for on an old one moves there (App\Http\Middleware\MoveToCanonicalHost).
 */
final class SiteHost
{
    public static function canonical(): string
    {
        return (string) parse_url((string) config('app.url'), PHP_URL_HOST);
    }

    /** @return list<string> */
    public static function legacy(): array
    {
        $hosts = config('app.legacy_hosts');

        return is_array($hosts) ? array_values(array_filter($hosts, is_string(...))) : [];
    }

    public static function isLegacy(string $host): bool
    {
        return in_array($host, self::legacy(), true);
    }

    /**
     * The root to write absolute links with: the address asked for when it is ours, otherwise APP_URL.
     * A Host header nobody owns never reaches a link or a cache key.
     */
    public static function root(Request $request): string
    {
        $host = $request->getHost();

        return $host === self::canonical() || self::isLegacy($host)
            ? $request->getSchemeAndHttpHost()
            : rtrim((string) config('app.url'), '/');
    }

    /** The address of a path on the current host, whatever host the request came in on: for canonical links. */
    public static function url(string $path): string
    {
        return rtrim((string) config('app.url'), '/').self::path($path);
    }

    /** A path on this site, or "/": never "//elsewhere" or "/\elsewhere", which a browser reads as another site. */
    public static function path(mixed $to): string
    {
        return is_string($to) && preg_match('#^/(?![/\\\\])[^\x00-\x1F\x7F]*$#', $to) === 1 ? $to : '/';
    }
}
