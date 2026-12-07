# Routing

CakeStart routes `/` to Home, `/sitemap.xml` to the static Sitemap and other public paths through the Section tree.

## Public controllers

A Section without a controller displays its HTML content. A Section with a controller and no action calls `index()` at the Section URL and `view($slug)` for one additional path segment. A configured suffix is required. With an explicit action, remaining segments are positional arguments.

The host controller receives the resolved Section:

```php
$section = $this->getRequest()->getAttribute('section');
```

When `Localization.enabled` is true, the host controller and layouts also receive the effective `sectionLocale` and `sectionHome` (an array with `id` and `url`, or `null` if no published Home exists). In host controllers, read these from the request attributes; layouts receive them as view variables. CakePHP’s locale is set before host dispatch. The existing Section tree remains the router.

With localization enabled, the request attribute `sectionPages` contains published, reachable non-404 sections in the current language, keyed by section ID. Each entry has `section` (the entity) and `url` (a site-relative Section URL, including `/` for the default Home). This includes pages hidden from the menu. Use it for layout links rather than guessing language prefixes. It is `null` when localization is disabled.

A normal auto-rendered HTML view is wrapped in the Section Layout. Explicit responses (including `return $this->render()`), redirects, JSON, downloads and disabled auto-rendering bypass the CMS Layout. Set view variables and let CakePHP render normally when you want the CMS Layout.

Controller middleware runs before the action, including `only` and `except` rules. Registered application services can be injected into controllers and action parameters as in CakePHP. A middleware response that stops dispatch or replaces the response body or status bypasses the CMS Layout. Application-level middleware is not run a second time.

Surplus positional arguments are rejected with HTTP 404 rather than silently ignored. Optional and variadic action parameters and dependency injection are supported. In production, unknown Section paths, missing controller actions and missing records use the enabled 404 Section of the resolved language, falling back to the default language if necessary. Keep each 404 Section enabled but excluded from navigation, indexing and the Sitemap.

For successful, automatically rendered CMS HTML pages, GET and HEAD requests are redirected with HTTP 301 to the standard URL: `/section/` for a Section, `/section/item` (or `/section/item.html` when configured) for a resource, and `/` for the default Home. Query strings are preserved. Error responses, non-GET/HEAD requests, standalone controller responses and custom application routes are not normalized by this rule. A custom SEO canonical does not change routing.

The Section URLs in `$breadcrumbs` follow the same standard, so breadcrumb links do not require a redirect.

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
