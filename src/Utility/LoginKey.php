<?php
declare(strict_types=1);

namespace CakeStart\Utility;

use Cake\Core\Configure;
use Cake\Utility\Security;
use Psr\Http\Message\ServerRequestInterface;

class LoginKey
{
    public static function generate(): string
    {
        return bin2hex(random_bytes(16));
    }

    /** A personal link can be rebuilt without storing its complete secret in the database. */
    public static function token(string $selector): string
    {
        if (!preg_match('/\A[a-f0-9]{32}\z/', $selector)) throw new \InvalidArgumentException('Invalid login key selector');
        return $selector . substr(hash_hmac('sha256', 'CakeStart.personal-login:' . $selector, Security::getSalt()), 0, 32);
    }

    public static function selector(?string $token): ?string
    {
        if ($token === null || !preg_match('/\A[a-f0-9]{64}\z/', $token)) return null;
        $selector = substr($token, 0, 32);
        return hash_equals(self::token($selector), $token) ? $selector : null;
    }

    public static function mode(): string
    {
        return (string)Configure::read('CakeStart.Auth.loginMode');
    }

    /** Only the canonical login endpoint can authenticate a password. */
    public static function isLoginRequest(ServerRequestInterface $request): bool
    {
        $params = $request->getAttribute('params', []);
        return ($params['plugin'] ?? null) === 'CakeStart'
            && ($params['prefix'] ?? null) === 'Admin'
            && ($params['controller'] ?? null) === 'Users'
            && ($params['action'] ?? null) === 'login';
    }

    public static function allowsPasswordRequest(ServerRequestInterface $request): bool
    {
        if ($request->getMethod() !== 'POST' || !self::isLoginRequest($request)) return false;
        if (!preg_match('~\A/admin/login(?:/([a-f0-9]{48}|[a-f0-9]{64}))?\z~', $request->getUri()->getPath(), $matches)) return false;
        return self::allowedPath($matches[1] ?? null);
    }

    public static function isSharedKey(?string $key): bool
    {
        return $key !== null && preg_match('/\A(?:[a-f0-9]{48}|[a-f0-9]{64})\z/', $key) === 1;
    }

    public static function allowedPath(?string $key): bool
    {
        return match (self::mode()) {
            'standard' => $key === null,
            'shared' => self::isSharedKey($key) && hash_equals((string)Configure::read('CakeStart.Auth.loginKey'), $key),
            'personal' => self::selector($key) !== null,
            default => false,
        };
    }

    /** Return the login URL for an authenticated user's own credential change. */
    public static function reauthenticationPath(string $selector): string
    {
        return match (self::mode()) {
            'standard' => self::path(),
            'shared' => self::path((string)Configure::read('CakeStart.Auth.loginKey')),
            'personal' => self::path(self::token($selector)),
            default => throw new \LogicException('Invalid login mode.'),
        };
    }

    public static function path(?string $key = null): string
    {
        return '/admin/login' . ($key === null ? '' : '/' . $key);
    }
}
