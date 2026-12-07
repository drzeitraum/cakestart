<?php
declare(strict_types=1);

namespace CakeStart\Middleware;

use Cake\Core\Configure;
use Cake\Http\Cookie\Cookie;
use Cake\Http\Response;
use DateTimeImmutable;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use CakeStart\Utility\VisitorFlagSigner;
use CakeStart\Utility\PublicUrl;

class VisitorFlagsMiddleware implements MiddlewareInterface
{
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $config = Configure::read('CakeStart.VisitorFlags', []);
        if (empty($config['enabled'])) return $handler->handle($request);

        $param = (string)($config['queryParam'] ?? 'token');
        $query = $request->getQueryParams();
        $token = $query[$param] ?? null;
        if (!is_string($token) || $token === '') return $handler->handle($request);

        foreach ($config['rules'] ?? [] as $rule) {
            $expected = $rule['token'] ?? null;
            if (!is_string($expected) || $expected === '' || !hash_equals($expected, $token)) continue;

            $expires = new DateTimeImmutable('+' . max(1, (int)($rule['days'] ?? 30)) . ' days');
            $name = (string)$rule['cookie'];
            $value = (string)($rule['value'] ?? '1');

            $cookie = Cookie::create($name, VisitorFlagSigner::sign($name, $value, $expires->getTimestamp()), [
                'expires' => $expires,
                'path' => '/',
                'secure' => $request->getUri()->getScheme() === 'https',
                'httponly' => true,
                'samesite' => 'Lax',
            ]);

            unset($query[$param]);
            $url = PublicUrl::path($request->getUri()->getPath(), (string)$request->getAttribute('base', ''));
            if ($query) $url .= '?' . http_build_query($query);

            return (new Response())->withStatus(302)->withHeader('Location', $url)
                ->withHeader('Cache-Control', 'no-store')
                ->withHeader('Referrer-Policy', 'no-referrer')
                ->withCookie($cookie);
        }

        return $handler->handle($request);
    }
}
