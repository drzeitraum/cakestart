<?php
declare(strict_types=1);

namespace CakeStart\Utility;

use Cake\Core\Configure;
use RuntimeException;

final class PublicUrl
{
    /** Resolve the configured or request-specific public mount path. */
    public static function mountPath(?string $base = null): string
    {
        $base ??= (string)Configure::read('App.base', '');
        if ($base === '' || $base === '/') {
            return '';
        }
        $base = rtrim($base, '/');
        if (!preg_match('~\A/(?:[A-Za-z0-9._\x7e-]|%[0-9A-Fa-f]{2})+(?:/(?:[A-Za-z0-9._\x7e-]|%[0-9A-Fa-f]{2})+)*\z~', $base)) {
            throw new RuntimeException('Invalid public application base path.');
        }
        foreach (explode('/', substr($base, 1)) as $segment) {
            $decoded = rawurldecode($segment);
            if ($decoded === '.' || $decoded === '..' || preg_match('~[\x00-\x20\x7f/\\\\]~', $decoded)) {
                throw new RuntimeException('Invalid public application base path.');
            }
        }
        return $base;
    }

    /** Add the mount path to an internal CakePHP path without creating a network-path URL. */
    public static function path(string $path, ?string $base = null): string
    {
        return self::mountPath($base) . '/' . ltrim(str_replace('\\', '%5C', $path), '/');
    }

    /** An explicit URL overrides both origin and mount path; App.fullBaseUrl stays an origin. */
    public static function siteBase(?string $url = null, ?string $base = null): string
    {
        $explicit = $url !== null;
        $url ??= (string)Configure::read('App.fullBaseUrl');
        $parts = parse_url($url);
        if (!filter_var($url, FILTER_VALIDATE_URL) || !$parts || !in_array($parts['scheme'] ?? '', ['http', 'https'], true)
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])) {
            throw new RuntimeException('Set App.fullBaseUrl to the public HTTP(S) origin or use --base-url with the full public site URL.');
        }
        $path = $parts['path'] ?? '';
        if (!$explicit && $path !== '' && $path !== '/') {
            throw new RuntimeException('App.fullBaseUrl must be an origin; use App.base for the public mount path.');
        }
        $mount = self::mountPath($explicit ? $path : $base);
        $origin = $parts['scheme'] . '://' . $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '');
        return $origin . $mount;
    }
}
