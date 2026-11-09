<?php

namespace App\Support;

/**
 * Decides whether the Vite dev-server "hot" file can serve the current
 * request.
 *
 * `npm run dev` binds to loopback and writes absolute asset URLs such as
 * `http://127.0.0.1:5173/...`. Those URLs only resolve on the developer's
 * machine, so requests arriving through a tunnel (Cloudflare, ngrok) or a
 * LAN address must fall back to the compiled build manifest instead of
 * rendering an unstyled page.
 */
class ViteHotFile
{
    public static function isReachableFrom(string $requestHost, string $hotUrl): bool
    {
        $hotHost = parse_url($hotUrl, PHP_URL_HOST);

        if (! is_string($hotHost) || $hotHost === '') {
            return false;
        }

        return ! (self::isLocalOnlyHost($hotHost) && ! self::isLocalOnlyHost($requestHost));
    }

    public static function isLocalOnlyHost(string $host): bool
    {
        $host = strtolower(trim($host, '[]'));

        return $host === 'localhost'
            || $host === '::1'
            || $host === '::'
            || $host === '0.0.0.0'
            || str_starts_with($host, '127.');
    }
}
