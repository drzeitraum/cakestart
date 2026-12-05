<?php
declare(strict_types=1);

namespace CakeStart\Utility;

final class SafeUrl
{
    public static function isAllowed(string $url): bool
    {
        // Browsers normalize control characters and backslashes in URLs.
        if ($url === '' || preg_match('/[\x00-\x20\x7f]/', $url) || str_contains($url, '\\')) {
            return false;
        }

        if (str_starts_with($url, '//')) {
            return false;
        }

        if (!preg_match('/^([^\/?#:]+):/', $url, $matches)) {
            return true;
        }

        $scheme = strtolower($matches[1]);
        if (in_array($scheme, ['mailto', 'tel'], true)) {
            return strlen($url) > strlen($matches[0]);
        }

        if (!in_array($scheme, ['http', 'https'], true)) {
            return false;
        }

        $parts = parse_url($url);

        return $parts !== false && !empty($parts['host']);
    }
}
