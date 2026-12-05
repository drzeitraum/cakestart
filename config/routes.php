<?php
declare(strict_types=1);

use Cake\Routing\RouteBuilder;

/** @var \Cake\Routing\RouteBuilder $routes */

$routes->scope('/admin', ['plugin' => 'CakeStart', 'prefix' => 'Admin'], function (RouteBuilder $routes) {
    $routes->connect('/', ['controller' => 'Dashboard', 'action' => 'index']);

    $routes->connect('/login/{key}', ['controller' => 'Users', 'action' => 'login'])
        ->setPass(['key'])
        ->setPatterns(['key' => '(?:[a-f0-9]{48}|[a-f0-9]{64})']);

    $routes->connect('/login', ['controller' => 'Users', 'action' => 'login']);
    $routes->connect('/login/**', ['controller' => 'Users', 'action' => 'login']);
    $routes->connect('/logout', ['controller' => 'Users', 'action' => 'logout']);

    $routes->fallbacks();
});

$routes->connect('/', ['plugin' => 'CakeStart', 'controller' => 'Sections', 'action' => 'home']);
$routes->connect('/sitemap.xml', ['plugin' => 'CakeStart', 'controller' => 'Sections', 'action' => 'sitemap',]);
$routes->connect('/{file}', ['plugin' => 'CakeStart', 'controller' => 'Sections', 'action' => 'sitemap'])
    ->setPass(['file'])->setPatterns(['file' => 'sitemap-[a-f0-9]{64}\\.xml']);
$routes->connect('/**', ['plugin' => 'CakeStart', 'controller' => 'Sections', 'action' => 'view']);
