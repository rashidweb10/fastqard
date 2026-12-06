<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use Throwable;

class GoogleMapsUrlResolver
{
    private const SHORT_HOSTS = ['maps.app.goo.gl', 'goo.gl'];

    public static function supports(?string $url): bool
    {
        $host = strtolower(parse_url(trim((string) $url), PHP_URL_HOST) ?: '');
        return self::isGoogleMapsHost($host);
    }

    /** Resolve Google Maps short links for an accurate in-card map preview. */
    public static function resolve(?string $url): ?string
    {
        $url = trim((string) $url);
        if ($url === '') {
            return null;
        }

        $host = strtolower(parse_url($url, PHP_URL_HOST) ?: '');
        if (!in_array($host, self::SHORT_HOSTS, true)) {
            return self::isGoogleMapsHost($host) ? $url : null;
        }

        $currentUrl = $url;

        try {
            for ($redirect = 0; $redirect < 5; $redirect++) {
                $response = Http::timeout(2)
                    ->withOptions(['allow_redirects' => false])
                    ->get($currentUrl);

                if (!$response->redirect()) {
                    $finalHost = strtolower(parse_url($currentUrl, PHP_URL_HOST) ?: '');
                    return self::isGoogleMapsHost($finalHost) ? $currentUrl : null;
                }

                $location = trim((string) $response->header('Location'));
                if ($location === '') {
                    return null;
                }

                $currentUrl = self::resolveRedirectUrl($currentUrl, $location);
                $nextHost = strtolower(parse_url($currentUrl, PHP_URL_HOST) ?: '');
                if (!self::isGoogleMapsHost($nextHost) || strtolower(parse_url($currentUrl, PHP_URL_SCHEME) ?: '') !== 'https') {
                    return null;
                }
            }
        } catch (Throwable) {
            return null;
        }

        $finalHost = strtolower(parse_url($currentUrl, PHP_URL_HOST) ?: '');
        return self::isGoogleMapsHost($finalHost) ? $currentUrl : null;
    }

    private static function isGoogleMapsHost(string $host): bool
    {
        return $host === 'google.com'
            || str_ends_with($host, '.google.com')
            || $host === 'google.co.in'
            || str_ends_with($host, '.google.co.in')
            || in_array($host, self::SHORT_HOSTS, true);
    }

    private static function resolveRedirectUrl(string $baseUrl, string $location): string
    {
        if (preg_match('~^https://~i', $location)) {
            return $location;
        }

        $base = parse_url($baseUrl);
        $origin = ($base['scheme'] ?? 'https') . '://' . ($base['host'] ?? '');

        if (str_starts_with($location, '//')) {
            return ($base['scheme'] ?? 'https') . ':' . $location;
        }

        if (str_starts_with($location, '/')) {
            return $origin . $location;
        }

        $directory = rtrim(dirname($base['path'] ?? '/'), '/');
        return $origin . ($directory ? $directory . '/' : '/') . $location;
    }
}
