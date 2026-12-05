# Routing

CakeStart routes `/` to Home, `/sitemap.xml` to the static Sitemap and other public paths through the Section tree.

## Public controllers

A Section without a controller displays its HTML content. A Section with a controller and no action calls `index()` at the Section URL and `view($slug)` for one additional path segment. A configured suffix is required. With an explicit action, remaining segments are positional arguments.

The host controller receives the resolved Section:

```php
$section = $this->getRequest()->getAttribute('section');
```

A normal auto-rendered HTML view is wrapped in the Section Layout. Explicit responses (including `return $this->render()`), redirects, JSON, downloads and disabled auto-rendering bypass the CMS Layout. Set view variables and let CakePHP render normally when you want the CMS Layout.

Controller middleware runs before the action, including `only` and `except` rules. Registered application services can be injected into controllers and action parameters as in CakePHP. A middleware response that stops dispatch or replaces the response body or status bypasses the CMS Layout. Application-level middleware is not run a second time.

## Custom routes

Register explicit application routes before the CMS catch-all and load CMS routes before generic public fallbacks. For example:

```php
$routes->connect('/lead', ['controller' => 'Leads', 'action' => 'add'])
    ->setMethods(['POST']);
```

## Admin routes

The installer supplies starter routes. When configuring routes yourself, use `Cake\Routing\RouteBuilder` and `DashedRoute` as in the demo. Reserve CakeStart controllers before application Admin fallbacks:

```php
$routes->prefix('Admin', ['path' => '/admin'], function (RouteBuilder $routes): void {
    $routes->connect('/{controller}', [
        'plugin' => 'CakeStart',
        'action' => 'index',
    ])->setPatterns([
        'controller' => 'sections|layouts|section-cells|users|dashboard|roles|permissions|tools',
    ]);

    $routes->connect('/{controller}/{action}/*', [
        'plugin' => 'CakeStart',
    ])->setPatterns([
        'controller' => 'sections|layouts|section-cells|users|dashboard|roles|permissions|tools',
    ]);

    $routes->fallbacks();
});

$routes->scope('/', function (RouteBuilder $builder): void {
    $builder->loadPlugin('CakeStart');
    $builder->fallbacks();
});
```

Keep the plugin's login/logout and public routes registered. See the demo `config/routes.php` for the complete route configuration.

Unknown paths and invalid resource suffixes return HTTP 404. See [Authentication](authentication.md) for protected Admin routes.
