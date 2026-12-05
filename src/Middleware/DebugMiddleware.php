<?php
declare(strict_types=1);

namespace CakeStart\Middleware;

use Authentication\IdentityInterface;
use Cake\Core\Configure;
use CakeStart\Service\Permission\PermissionService;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

class DebugMiddleware implements MiddlewareInterface
{
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $enabled = (bool)Configure::read('CakeStart.Debug.enabled', false);
        Configure::write('debug', $enabled);

        if (!$enabled) {
            $debugUserId = filter_var(Configure::read('CakeStart.Debug.userId'), FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 1],
            ]);
            $identity = $request->getAttribute('identity');

            if ($debugUserId !== false && $identity instanceof IdentityInterface) {
                $userId = filter_var($identity->getIdentifier(), FILTER_VALIDATE_INT, [
                    'options' => ['min_range' => 1],
                ]);

                if ($userId === $debugUserId && (new PermissionService())->isAdmin($userId)) {
                    Configure::write('debug', true);
                }
            }
        }

        return $handler->handle($request);
    }
}
