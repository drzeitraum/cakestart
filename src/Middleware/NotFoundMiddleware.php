<?php
declare(strict_types=1);

namespace CakeStart\Middleware;

use Authentication\Authenticator\UnauthenticatedException;
use Cake\Core\Configure;
use Cake\Core\Exception\HttpErrorCodeInterface;
use Cake\Http\Exception\ForbiddenException;
use Cake\Http\Response;
use Cake\Http\ServerRequest;
use Cake\Log\Log;
use CakeStart\View\AppView;
use CakeStart\Controller\SectionsController;
use CakeStart\Utility\LoginKey;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

class NotFoundMiddleware implements MiddlewareInterface
{
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        try {
            return $handler->handle($request);
        } catch (HttpErrorCodeInterface $e) {
            $path = $request->getUri()->getPath();
            if (!$request instanceof ServerRequest || ($path !== '/admin' && !str_starts_with($path, '/admin/'))) {
                throw $e;
            }

            $identity = $request->getAttribute('identity');
            $authenticatedRequest = $request->getAttribute('authentication') !== null;
            $hiddenGuest = LoginKey::mode() !== 'standard' && $authenticatedRequest && !$identity;
            $forbidden = $authenticatedRequest && $e instanceof ForbiddenException && (int)$e->getCode() === 403;

            if ((int)$e->getCode() !== 404 && !$forbidden && !($hiddenGuest && $e instanceof UnauthenticatedException)) {
                throw $e;
            }

            if ($forbidden) {
                // Log the route, not the URL or request data, which may contain secrets.
                Log::warning('CakeStart administrative access denied (403): ' . json_encode([
                        'userId' => $identity?->getIdentifier(),
                        'method' => $request->getMethod(),
                        'plugin' => $request->getParam('plugin'),
                        'controller' => $request->getParam('controller'),
                        'action' => $request->getParam('action'),
                    ], JSON_INVALID_UTF8_SUBSTITUTE));
            }

            // Use the same error page for denied and missing administrative actions.
            if ($identity && $path !== '/admin/login' && !str_starts_with($path, '/admin/login/')) {
                // Preserve normal 404 diagnostics for developers.
                if (Configure::read('debug') && !$forbidden) {
                    throw $e;
                }

                $view = new AppView($request);
                $body = $request->getMethod() === 'HEAD' ? '' : $view->render('CakeStart.Error/admin404', 'CakeStart.admin');
                return (new Response())->withStatus(404)
                    ->withType('html')
                    ->withHeader('X-Robots-Tag', 'noindex')
                    ->withHeader('Cache-Control', 'private, no-store')
                    ->withHeader('Referrer-Policy', 'no-referrer')
                    ->withStringBody($body);
            }

            // Render the public 404 Section without a login redirect.
            $publicRequest = $request->withUri($request->getUri()->withPath('/404')->withQuery(''))
                ->withRequestTarget('/404')->withMethod('GET')->withParsedBody(null)->withQueryParams([])
                ->withAttribute('params', ['plugin' => 'CakeStart', 'prefix' => null, 'controller' => 'Sections', 'action' => 'view', 'pass' => ['404']]);
            try {
                $controller = new SectionsController($publicRequest);
                $response = ($controller->view('404') ?? $controller->render('view'))->withStatus(404)
                    ->withHeader('X-Robots-Tag', 'noindex')
                    ->withHeader('Cache-Control', 'private, no-store')
                    ->withHeader('Referrer-Policy', 'no-referrer');
                return $request->getMethod() === 'HEAD' ? $response->withStringBody('') : $response;
            } catch (HttpErrorCodeInterface $fallback) {
                // Keep protected pages hidden even if the public 404 Section is missing.
                if ((int)$fallback->getCode() !== 404) {
                    throw $fallback;
                }
                return (new Response())->withStatus(404)
                    ->withType('text')
                    ->withHeader('Cache-Control', 'private, no-store')
                    ->withHeader('X-Robots-Tag', 'noindex')
                    ->withHeader('Referrer-Policy', 'no-referrer')
                    ->withStringBody($request->getMethod() === 'HEAD' ? '' : 'Not Found');
            }
        }
    }
}
