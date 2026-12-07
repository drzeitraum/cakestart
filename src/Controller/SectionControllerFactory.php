<?php
declare(strict_types=1);

/**
 * The controller lifecycle is adapted from CakePHP ControllerFactory.
 * Copyright (c) Cake Software Foundation, Inc. (https://cakefoundation.org)
 * Licensed under the MIT License (https://opensource.org/licenses/MIT).
 */
namespace CakeStart\Controller;

use Cake\Controller\ComponentRegistry;
use Cake\Controller\ControllerFactory;
use Cake\Controller\Exception\InvalidParameterException;
use Closure;
use ReflectionFunction;
use Cake\Http\ServerRequest;
use Cake\Routing\Router;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/** Dispatch a Section's host controller while preserving the CMS fragment contract. */
class SectionControllerFactory extends ControllerFactory
{
    private bool $standalone = true;
    private ?ResponseInterface $fragment = null;

    public function dispatch(ServerRequest $request): array
    {
        $previousRequest = $this->container->has(ServerRequest::class)
            ? $this->container->get(ServerRequest::class) : null;
        $previousComponents = $this->container->has(ComponentRegistry::class)
            ? $this->container->get(ComponentRegistry::class) : null;
        $routerRequest = Router::getRequest();

        // The nested controller must not reuse the outer controller's component registry.
        try {
            $this->container->add(ServerRequest::class, $request, true);
            $this->container->addShared(ComponentRegistry::class, new ComponentRegistry(container: $this->container), true);
            if ($routerRequest !== null) {
                Router::setRequest($request);
            }

            $class = $this->getControllerClass($request);
            // Container autowiring may cache controllers; every Section dispatch needs a fresh instance.
            if ($class !== null && $this->container->has($class) && !(new \ReflectionClass($class))->isAbstract()) {
                $controller = $this->container->getNew($class);
                if ($controller->getRequest() !== $request) {
                    throw new \RuntimeException('Section controllers must be created with the current request.');
                }
            } else {
                $controller = $this->create($request);
            }
            $controller->viewBuilder()->disableAutoLayout()->addHelper('CakeStart.CakeStart');
            $this->standalone = true;
            $this->fragment = null;
            $response = $this->invoke($controller);

            // A middleware response replacing the fragment must not acquire the CMS layout.
            $standalone = $this->standalone || $this->fragment === null
                || $response->getBody() !== $this->fragment->getBody()
                || $response->getStatusCode() !== $this->fragment->getStatusCode();

            return [
                'response' => $response,
                'standalone' => $standalone,
                'pageMeta' => (array)($controller->viewBuilder()->getVar('pageMeta') ?? []),
                'pageBreadcrumb' => $controller->viewBuilder()->getVar('pageBreadcrumb'),
            ];
        } finally {
            if ($previousRequest !== null) {
                $this->container->add(ServerRequest::class, $previousRequest, true);
            }
            if ($previousComponents !== null) {
                $this->container->addShared(ComponentRegistry::class, $previousComponents, true);
            }
            if ($routerRequest !== null) {
                Router::setRequest($routerRequest);
            }
        }
    }

    protected function getActionArgs(Closure $action, array $passedParams): array
    {
        $args = parent::getActionArgs($action, $passedParams);
        $signature = new ReflectionFunction($action);

        // CakePHP appends unused positional arguments; PHP silently accepts them.
        if (!$signature->isVariadic() && count($args) > $signature->getNumberOfParameters()) {
            throw new InvalidParameterException('Unexpected Section action arguments.');
        }

        return $args;
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        if (!$request instanceof ServerRequest) {
            throw new \InvalidArgumentException('A CakePHP ServerRequest is required for Section dispatch.');
        }
        $controller = $this->controller;
        $controller->setRequest($request);
        $this->container->add(ServerRequest::class, $request, true);
        if (Router::getRequest() !== null) {
            Router::setRequest($request);
        }

        $response = $controller->startupProcess();
        if ($response !== null) {
            return $response;
        }

        $action = $controller->getAction();
        $args = $this->getActionArgs($action, array_values((array)$request->getParam('pass')));
        $controller->invokeAction(function (...$parameters) use ($action, $controller) {
            $result = $action(...$parameters);
            $this->standalone = $result !== null || !$controller->isAutoRenderEnabled();

            return $result;
        }, $args);

        $response = $controller->shutdownProcess();
        if ($response !== null) {
            $this->standalone = true;
            return $response;
        }

        $this->fragment = $controller->getResponse();
        return $this->fragment;
    }
}
