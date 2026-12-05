<?php
declare(strict_types=1);

namespace CakeStart\Utility;

use Cake\Core\Configure;


final class VisitorFlagSigner
{
    public static function sign(string $name, string $value, int $expires): string
    {
        $encoded = rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
        $payload = $encoded . '.' . $expires;
        $signature = hash_hmac('sha256', $name . ':' . $payload, self::key());

        return $payload . '.' . $signature;
    }

    public static function verify(string $name, string $value, mixed $cookie): bool
    {
        if (!is_string($cookie)) return false;

        $parts = explode('.', $cookie);
        if (count($parts) !== 3 || !ctype_digit($parts[1])) return false;
        if ((int)$parts[1] <= time()) return false;

        return hash_equals(self::sign($name, $value, (int)$parts[1]), $cookie);
    }

    private static function key(): string
    {
        $key = (string)Configure::read('CakeStart.VisitorFlags.signingKey', '');
        if (strlen($key) < 32) throw new \RuntimeException('VisitorFlags signing key must contain at least 32 characters.');

        return $key;
    }
}
