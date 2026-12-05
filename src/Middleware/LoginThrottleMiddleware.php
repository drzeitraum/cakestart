<?php
declare(strict_types=1);

namespace CakeStart\Middleware;

use Cake\Core\Configure;
use Cake\Http\Response;
use Cake\Log\Log;
use CakeStart\Service\Auth\LoginThrottleService;
use CakeStart\Utility\LoginKey;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

class LoginThrottleMiddleware implements MiddlewareInterface
{
    public function __construct(private ?LoginThrottleService $service = null)
    {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if (!Configure::read('CakeStart.Auth.throttle.enabled', true) || !LoginKey::allowsPasswordRequest($request)) {
            return $handler->handle($request);
        }

        // Only trust the address supplied by the web server, not client headers.
        $ip = (string)($request->getServerParams()['REMOTE_ADDR'] ?? '');
        try {
            $retryAfter = ($this->service ?? new LoginThrottleService())->reserve(
                $ip,
                (int)Configure::read('CakeStart.Auth.throttle.maxAttempts', 10),
                (int)Configure::read('CakeStart.Auth.throttle.windowSeconds', 900),
            );
        } catch (\Throwable $e) {
            // Never fall back to unrestricted password authentication.
            Log::error('CakeStart login throttle failed: ' . $e::class);
            return $this->response(503, __('Sign-in is temporarily unavailable. Contact the administrator.'));
        }

        if ($retryAfter > 0) {
            return $this->response(429, __('Too many sign-in attempts. Try again in {0} seconds.', $retryAfter))
                ->withHeader('Retry-After', (string)$retryAfter);
        }
        return $handler->handle($request);
    }

    private function response(int $status, string $message): Response
    {
        return (new Response())->withStatus($status)->withType('txt')->withStringBody($message)
            ->withHeader('Cache-Control', 'private, no-store')->withHeader('Referrer-Policy', 'no-referrer')
            ->withHeader('X-Robots-Tag', 'noindex');
    }
}
