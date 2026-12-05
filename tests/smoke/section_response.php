<?php
declare(strict_types=1);

namespace {
    require getcwd() . '/vendor/autoload.php';
}

namespace App\Controller {
    use Cake\Controller\Controller;
    use Cake\Controller\ComponentRegistry;
    use Cake\Http\Response;
    use Cake\Http\ServerRequest;
    use Psr\Http\Message\ServerRequestInterface;
    use Psr\Http\Message\ResponseInterface;
    use Psr\Http\Server\MiddlewareInterface;
    use Psr\Http\Server\RequestHandlerInterface;

    class SmokeService
    {
    }

    class SmokeMiddleware implements MiddlewareInterface
    {
        public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
        {
            return $handler->handle($request->withAttribute('smoke', 'allowed'))->withHeader('X-Middleware', 'yes');
        }
    }

    class SmokeInjectedController extends Controller
    {
        public function __construct(ServerRequest $request, private SmokeService $service, ComponentRegistry $components)
        {
            parent::__construct($request, components: $components);
        }

        public function index(SmokeService $service): Response
        {
            if ($service !== $this->service || $this->getRequest()->getAttribute('section')->controller !== 'SmokeInjected') {
                throw new \RuntimeException('Controller constructor injection failed.');
            }
            return $this->getResponse()->withStringBody('Injected');
        }
    }

    class CakeStartResponseSmokeController extends Controller
    {
        public function initialize(): void
        {
            $this->middleware(static function ($request, $handler) {
                return (new Response())->withStatus(403)->withStringBody('Middleware denied');
            }, ['only' => 'middlewareDenied']);

            $this->middleware(SmokeMiddleware::class, ['only' => 'middlewareAllowed']);

            $this->middleware(static function ($request, $handler) {
                $handler->handle($request);
                return (new Response())->withStatus(403)->withStringBody('Middleware replaced');
            }, ['only' => 'middlewareReplaced']);

            $this->middleware(static function ($request, $handler) {
                throw new \RuntimeException('Middleware failure');
            }, ['only' => 'middlewareThrows']);
        }

        public function middlewareDenied(): void
        {
            throw new \RuntimeException('Denied action must not run.');
        }

        public function middlewareAllowed(SmokeService $service, string $slug, ServerRequest $request): void
        {
            if ($slug !== '0' || $request !== $this->getRequest()
                || $request->getAttribute('smoke') !== 'allowed'
                || $request->getAttribute('section')->controller !== 'CakeStartResponseSmoke') {
                throw new \RuntimeException('Middleware request or action arguments lost.');
            }
            $this->set('pageMeta', ['is_indexable' => false]);
        }

        public function middlewareReplaced(): void
        {
        }

        public function middlewareThrows(): void
        {
            throw new \RuntimeException('Action must not run.');
        }

        public function index(): void
        {
            $this->setResponse($this->getResponse()->withStatus(201)->withHeader('X-Smoke', 'html'));
        }

        public function errorTest(): void
        {
            $this->setResponse($this->getResponse()->withStatus(422));
        }

        public function startupProcess(): ?\Psr\Http\Message\ResponseInterface
        {
            if ($this->getRequest()->getParam('action') === 'startupTest') {
                return $this->getResponse()->withStatus(403)->withStringBody('Denied');
            }
            return parent::startupProcess();
        }

        public function shutdownProcess(): ?\Psr\Http\Message\ResponseInterface
        {
            if ($this->getRequest()->getParam('action') === 'shutdownTest') {
                return $this->getResponse()->withStatus(202)->withStringBody('Done');
            }
            return parent::shutdownProcess();
        }

        public function startupTest(): void
        {
            throw new \RuntimeException('Startup response must skip the action.');
        }

        public function shutdownTest(): void
        {
        }

        public function render(?string $template = null, ?string $layout = null): Response
        {
            $this->disableAutoRender();
            return $this->getResponse()->withStringBody('<p>Fragment</p>');
        }

        public function redirectTest(): Response
        {
            return $this->getResponse()->withStatus(302)->withHeader('Location', '/news/');
        }

        public function jsonTest(): Response
        {
            return $this->getResponse()->withType('json')->withStringBody('{"ok":true}');
        }

        public function emptyTest(): Response
        {
            return $this->getResponse()->withStatus(204);
        }

        public function explicitHtml(): Response
        {
            return $this->getResponse()->withStringBody('<p>Standalone</p>');
        }

        public function noRender(): void
        {
            $this->disableAutoRender();
            $this->setResponse($this->getResponse()->withStringBody('Raw response'));
        }
    }
}

namespace {
    use Cake\Core\Configure;
    use Cake\Core\ContainerFactory;
    use Cake\Core\ContainerInterface;
    use Cake\Controller\ComponentRegistry;
    use Cake\Routing\Router;
    use App\Controller\SmokeMiddleware;
    use App\Controller\SmokeService;
    use App\Controller\SmokeInjectedController;
    use Cake\Controller\ControllerFactory;
    use Cake\Controller\Exception\InvalidParameterException;
    use Cake\Http\Exception\NotFoundException;
    use Cake\Http\ServerRequest;
    use CakeStart\Controller\SectionsController;

    Configure::write('App.namespace', 'App');
    Configure::write('App.encoding', 'UTF-8');

    $controller = (new ReflectionClass(SectionsController::class))->newInstanceWithoutConstructor();
    $controller->setRequest(new ServerRequest(['url' => '/test/']));
    $method = new ReflectionMethod(SectionsController::class, 'renderApplicationAction');
    $section = (object)['controller' => 'CakeStartResponseSmoke', 'prefix' => null];

    try {
        $method->invoke($controller, $section, 'index');
        throw new RuntimeException('Dispatch without the application container must fail.');
    } catch (NotFoundException $e) {
        if ($e->getCode() !== 404) {
            throw $e;
        }
    }

    $container = ContainerFactory::create();
    $container->add(ServerRequest::class, $controller->getRequest());
    $container->add(ContainerInterface::class, $container);
    $container->addShared(ComponentRegistry::class, new ComponentRegistry($controller, $container));
    (new ReflectionProperty(SectionsController::class, 'applicationContainer'))->setValue($controller, $container);

    $cases = [
        'index' => [201, false, '<p>Fragment</p>'],
        'errorTest' => [422, false, '<p>Fragment</p>'],
        'startupTest' => [403, true, 'Denied'],
        'shutdownTest' => [202, true, 'Done'],
        'redirectTest' => [302, true, ''],
        'jsonTest' => [200, true, '{"ok":true}'],
        'emptyTest' => [204, true, ''],
        'explicitHtml' => [200, true, '<p>Standalone</p>'],
        'noRender' => [200, true, 'Raw response'],
    ];
    foreach ($cases as $action => [$status, $standalone, $body]) {
        $result = $method->invoke($controller, $section, $action);
        $response = $result['response'];
        if ($response->getStatusCode() !== $status || $result['standalone'] !== $standalone
            || (string)$response->getBody() !== $body) {
            throw new RuntimeException('Unexpected response: ' . $action);
        }
        if ($action === 'index' && $response->getHeaderLine('X-Smoke') !== 'html') {
            throw new RuntimeException('Missing host header.');
        }
        if ($action === 'redirectTest' && $response->getHeaderLine('Location') !== '/news/') {
            throw new RuntimeException('Missing redirect location.');
        }
        if ($action === 'jsonTest' && !str_starts_with($response->getHeaderLine('Content-Type'), 'application/json')) {
            throw new RuntimeException('Missing JSON content type.');
        }
    }

    // Exercise both container implementations with a real application context.
    foreach (['league', 'cake'] as $containerType) {
        Configure::write('App.container', $containerType);
        $container = ContainerFactory::create();
        $outerRequest = $controller->getRequest();
        $outerComponents = new ComponentRegistry($controller, $container);
        $container->add(ServerRequest::class, $outerRequest);
        $container->add(ContainerInterface::class, $container);
        $container->addShared(ComponentRegistry::class, $outerComponents);
        $container->addShared(SmokeService::class);
        $container->addShared(SmokeMiddleware::class);
        $container->add(SmokeInjectedController::class)
            ->addArgument(ServerRequest::class)
            ->addArgument(SmokeService::class)
            ->addArgument(ComponentRegistry::class);
        Router::setRequest($outerRequest);
        (new ReflectionProperty(SectionsController::class, 'applicationContainer'))->setValue($controller, $container);

        $cases = [
            'middlewareDenied' => [403, true, 'Middleware denied', []],
            'middlewareAllowed' => [200, false, '<p>Fragment</p>', ['0']],
            'middlewareReplaced' => [403, true, 'Middleware replaced', []],
        ];
        foreach ($cases as $action => [$status, $standalone, $body, $args]) {
            $result = $method->invoke($controller, $section, $action, $args);
            $response = $result['response'];
            if ($response->getStatusCode() !== $status || $result['standalone'] !== $standalone
                || (string)$response->getBody() !== $body) {
                throw new RuntimeException('Unexpected middleware response: ' . $action);
            }
            if ($action === 'middlewareAllowed' && ($response->getHeaderLine('X-Middleware') !== 'yes'
                || $result['pageMeta'] !== ['is_indexable' => false])) {
                throw new RuntimeException('Middleware headers or page metadata lost.');
            }
        }

        try {
            $method->invoke($controller, $section, 'middlewareThrows');
            throw new RuntimeException('Expected middleware exception.');
        } catch (RuntimeException $e) {
            if ($e->getMessage() !== 'Middleware failure') {
                throw $e;
            }
        }

        $injectedSection = (object)['controller' => 'SmokeInjected', 'prefix' => null];
        $result = $method->invoke($controller, $injectedSection, 'index');
        if (!$result['standalone'] || (string)$result['response']->getBody() !== 'Injected') {
            throw new RuntimeException('Unexpected injected controller response.');
        }

        try {
            $method->invoke($controller, $section, 'middlewareAllowed');
            throw new RuntimeException('Missing action argument must fail.');
        } catch (InvalidParameterException $e) {
            if ($e->getCode() !== 404) {
                throw $e;
            }
        }

        // The stock factory must inject the container into the CMS action.
        $outerFactory = new ControllerFactory($container);
        (new ReflectionProperty(ControllerFactory::class, 'controller'))->setValue($outerFactory, $controller);
        $resolve = new ReflectionMethod(ControllerFactory::class, 'getActionArgs');
        if ($resolve->invoke($outerFactory, $controller->view(...), ['test']) !== ['test', $container]) {
            throw new RuntimeException('Application container injection into Section failed.');
        }

        if ($container->get(ServerRequest::class) !== $outerRequest
            || $container->get(ComponentRegistry::class) !== $outerComponents
            || $outerComponents->getController() !== $controller || Router::getRequest() !== $outerRequest) {
            throw new RuntimeException('Outer request context was not restored.');
        }
    }

    echo "Section response smoke test passed (9 response cases, 14 middleware/DI cases and 1 missing-container case).\n";
}
