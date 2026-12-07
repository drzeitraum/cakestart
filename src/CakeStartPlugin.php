<?php
declare(strict_types=1);

namespace CakeStart;

use Authentication\AuthenticationService;
use Authentication\AuthenticationServiceInterface;
use Authentication\AuthenticationServiceProviderInterface;
use Authentication\Identifier\PasswordIdentifier;
use Authentication\Middleware\AuthenticationMiddleware;
use Cake\Cache\Cache;
use Cake\Cache\Engine\FileEngine;
use Cake\Console\CommandCollection;
use Cake\Core\BasePlugin;
use Cake\Core\Configure;
use Cake\Core\ContainerInterface;
use Cake\Core\Plugin;
use Cake\Core\PluginApplicationInterface;
use Cake\Http\MiddlewareQueue;
use Cake\Http\Middleware\CsrfProtectionMiddleware;
use Cake\Routing\Middleware\RoutingMiddleware;
use Cake\Routing\RouteBuilder;
use CakeStart\Authenticator\SessionAuthenticator;
use CakeStart\Middleware\DebugMiddleware;
use CakeStart\Middleware\LoginThrottleMiddleware;
use CakeStart\Middleware\NotFoundMiddleware;
use Psr\Http\Message\ServerRequestInterface;
use CakeStart\Middleware\VisitorFlagsMiddleware;
use CakeStart\Utility\LoginKey;
use CakeStart\Utility\PublicUrl;
use CakeStart\Service\SectionSnapshot;

class CakeStartPlugin extends BasePlugin implements AuthenticationServiceProviderInterface
{
    public function bootstrap(PluginApplicationInterface $app): void
    {
        parent::bootstrap($app);

        if (!Plugin::isLoaded('Authentication')) {
            $app->addPlugin('Authentication');
        }

        // Load .env if the application has not already loaded it.
        $envFile = CONFIG . '.env';
        if (is_file($envFile)) {
            (new \josegonzalez\Dotenv\Loader([$envFile]))
                ->parse()
                ->skipExisting()
                ->putenv()
                ->toEnv()
                ->toServer();
        }

        // Default CakeStart configuration from the plugin.
        $config = require dirname(__DIR__) . '/config/cakestart.php';

        // Application configuration overrides the defaults.
        $appConfigFile = ROOT . DS . 'config' . DS . 'cakestart.php';

        if (is_file($appConfigFile)) {
            $appConfig = require $appConfigFile;
            $config = array_replace_recursive($config, $appConfig);
        }

        // Login key from config/.env
        $config['Auth']['loginKey'] = trim((string)env('CAKESTART_LOGIN_KEY', ''));

        // Keep the previous boolean setting compatible with existing applications.
        $config['Auth']['loginMode'] ??= $config['Auth']['loginKeyEnabled'] ? 'shared' : 'standard';
        if (!in_array($config['Auth']['loginMode'], ['standard', 'shared', 'personal'], true)) {
            throw new \RuntimeException('Invalid CakeStart.Auth.loginMode');
        }

        if ($config['Auth']['loginMode'] === 'shared' && !LoginKey::isSharedKey($config['Auth']['loginKey'])) {
            throw new \RuntimeException('CAKESTART_LOGIN_KEY must contain 48 or 64 lowercase hexadecimal characters.');
        }

        // An application may configure this pool in its own Cache settings.
        if (Cache::getConfig(SectionSnapshot::POOL) === null) {
            $ttl = $config['SectionCache']['ttl'];
            if (!is_int($ttl) || $ttl < 1) {
                throw new \InvalidArgumentException('CakeStart.SectionCache.ttl must be a positive integer in seconds.');
            }

            Cache::setConfig(SectionSnapshot::POOL, [
                'className' => FileEngine::class,
                'path' => CACHE,
                'prefix' => 'cs_sections_' . substr(hash('sha256', ROOT), 0, 16) . '_',
                'duration' => $ttl,
                'fallback' => false,
            ]);
        }

        Configure::write('CakeStart', $config);
        Configure::write('Session', $config['Session']);
        Configure::write('debug', (bool)Configure::read('CakeStart.Debug.enabled', false));
    }

    public function routes(RouteBuilder $routes): void
    {
        $routes->plugin('CakeStart', ['path' => '/cake-start'], function (RouteBuilder $builder) {
            $builder->fallbacks();
        });

        parent::routes($routes);
    }

    public function middleware(MiddlewareQueue $middlewareQueue): MiddlewareQueue
    {
        $middlewareQueue = parent::middleware($middlewareQueue);

        $middlewareQueue->insertBefore(RoutingMiddleware::class, new VisitorFlagsMiddleware());
        $middlewareQueue->insertBefore(RoutingMiddleware::class, new NotFoundMiddleware());
        // Validate CSRF before reserving a password attempt.
        $middlewareQueue->insertAfter(CsrfProtectionMiddleware::class, new LoginThrottleMiddleware());
        $middlewareQueue->insertAfter(LoginThrottleMiddleware::class, new AuthenticationMiddleware($this));
        $middlewareQueue->insertAfter(AuthenticationMiddleware::class, new DebugMiddleware());
        // Render controller 404s with the authenticated request.
        $middlewareQueue->insertAfter(DebugMiddleware::class, new NotFoundMiddleware());

        return $middlewareQueue;
    }

    public function console(CommandCollection $commands): CommandCollection
    {
        return parent::console($commands);
    }

    public function services(ContainerInterface $container): void
    {
    }

    public function getAuthenticationService(ServerRequestInterface $request): AuthenticationServiceInterface
    {
        $service = new AuthenticationService([
            'unauthenticatedRedirect' => LoginKey::mode() === 'standard'
                ? PublicUrl::path(LoginKey::path(), (string)$request->getAttribute('base', ''))
                : null,
            'queryParam' => 'redirect',
            'redirectValidation' => ['enabled' => true],
        ]);

        $fields = [
            PasswordIdentifier::CREDENTIAL_USERNAME => 'username',
            PasswordIdentifier::CREDENTIAL_PASSWORD => 'password',
        ];

        $service->loadAuthenticator(SessionAuthenticator::class);

        // Check the secret and the route BEFORE Authentication.Form can create an identity.
        if (!LoginKey::allowsPasswordRequest($request)) return $service;
        $path = $request->getUri()->getPath();
        $key = $path === LoginKey::path() ? null : substr($path, strlen(LoginKey::path()) + 1);

        $finder = LoginKey::mode() === 'personal'
            ? ['personalLogin' => ['selector' => LoginKey::selector($key)]]
            : 'active';

        $service->loadAuthenticator('Authentication.Form', [
            'fields' => $fields,
            'loginUrl' => LoginKey::path($key),
            'identifier' => [
                'className' => 'Authentication.Password',
                'fields' => $fields,
                'resolver' => [
                    'className' => 'Authentication.Orm',
                    'userModel' => 'CakeStart.Users',
                    'finder' => $finder,
                ],
            ],
        ]);

        return $service;
    }
}
