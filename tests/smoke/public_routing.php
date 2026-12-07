<?php
declare(strict_types=1);

namespace {
    require getcwd() . '/vendor/autoload.php';
}

namespace App\Controller {
    use Cake\Controller\Controller;
    use Cake\Http\Exception\NotFoundException;
    use Cake\Http\Response;

    class PublicRoutingSmokeController extends Controller
    {
        public static array $lastContext = [];

        public function index(): void
        {
        }

        public function item(string $slug): void
        {
            if (!in_array($slug, ['valid', 'blocked'], true)) {
                throw new NotFoundException();
            }
            $this->set('pageBreadcrumb', 'Valid article');
            $this->set('pageMeta', [
                'title' => 'Article title',
                'description' => 'Article description',
                'is_indexable' => !$this->getRequest()->getQuery('noindex'),
                'translations' => [
                    'en' => ['url' => '/docs/valid', 'is_indexable' => true],
                    'ru' => ['url' => '/ru/docs/valid', 'is_indexable' => true],
                ],
            ]);
        }

        public function optional(?string $slug = null): void
        {
        }

        public function variadic(string ...$parts): void
        {
        }

        public function json(): Response
        {
            return $this->getResponse()->withType('json')->withStringBody('{"ok":true}');
        }

        public function render(?string $template = null, ?string $layout = null): Response
        {
            // Exercise the real host ViewBuilder before the outer Section layout runs.
            $view = $this->createView();
            $api = $view->CakeStart;
            $section = $this->getRequest()->getAttribute('section');
            $menu = array_column($api->navigation(), 'url');
            $crumbs = $api->breadcrumbs();
            $meta = $api->meta();
            $languages = $api->languages();
            $locale = $this->getRequest()->getAttribute('sectionLocale');
            $prefix = $locale === 'ru' ? '/ru' : '';
            $base = $this->getRequest()->getAttribute('base');
            if (!$api instanceof \CakeStart\View\Helper\CakeStartHelper
                || $api->section() !== $section || $api->locale() !== $locale
                || $api->homeUrl() !== $base . $prefix . '/'
                || !in_array($base . $prefix . '/docs/', $menu, true)
                || !$crumbs || !end($crumbs)['current']
                || count(array_filter(array_column($crumbs, 'current'))) !== 1
                || empty($meta['title']) || count($languages) !== 2) {
                throw new \RuntimeException('Developer API unavailable in host template.');
            }
            $pass = (array)$this->getRequest()->getParam('pass');
            if ($pass !== [] && $pass[0] === 'valid') {
                if (end($crumbs)['title'] !== 'Valid article' || end($crumbs)['id'] !== null
                    || $meta['title'] !== 'Article title' || $meta['description'] !== 'Article description') {
                    throw new \RuntimeException('Resource context missing in host template.');
                }
                if ($section->slug === 'docs') {
                    if ($languages['en']['url'] !== $base . '/docs/valid'
                        || $languages['ru']['url'] !== $base . '/ru/docs/valid'
                        || ($this->getRequest()->getQuery('noindex') ? $meta['hreflang'] !== [] : count($meta['hreflang']) !== 2)) {
                        throw new \RuntimeException('Resource translation context incorrect in host template.');
                    }
                }
            }
            self::$lastContext = ['crumbs' => $crumbs, 'meta' => $meta, 'languages' => $languages];
            $this->disableAutoRender();

            return $this->getResponse()->withStringBody('Fragment');
        }
    }

    class PublicResourceSmokeController extends PublicRoutingSmokeController
    {
        public function view(string $slug): void
        {
            $this->item($slug);
        }
    }
}

namespace {
    use Cake\Cache\Cache;
    use Cake\Controller\ComponentRegistry;
    use Cake\Core\Configure;
    use Cake\Core\ContainerFactory;
    use Cake\Core\ContainerInterface;
    use Cake\Core\Plugin;
    use Cake\I18n\I18n;
    use CakeStart\CakeStartPlugin;
    use Cake\Database\ExpressionInterface;
    use Cake\Datasource\ResultSetDecorator;
    use Cake\Datasource\ResultSetInterface;
    use Cake\Http\Response;
    use Cake\Http\ServerRequest;
    use Cake\ORM\Query\SelectQuery;
    use Cake\ORM\Table;
    use Cake\Routing\Router;
    use CakeStart\Controller\SectionsController;
    use CakeStart\Model\Entity\Section;
    use CakeStart\Model\Table\SectionsTable;
    use Laminas\Diactoros\Uri;
    use function Cake\I18n\__d;

    class PublicRouteQuery extends SelectQuery
    {
        public function __construct(private array $rows) {}

        public function where(ExpressionInterface|\Closure|array|string|null $conditions = null, array $types = [], bool $overwrite = false)
        {
            $this->rows = array_values(array_filter($this->rows, static function ($row) use ($conditions) {
                foreach ($conditions as $field => $value) {
                    if ($row->{str_replace(' IS', '', $field)} !== $value) {
                        return false;
                    }
                }
                return true;
            }));
            return $this;
        }

        public function orderBy(ExpressionInterface|\Closure|array|string $fields, bool $overwrite = false)
        {
            return $this;
        }

        public function first(): mixed
        {
            return $this->rows[0] ?? null;
        }

        public function all(): ResultSetInterface
        {
            return new ResultSetDecorator($this->rows);
        }
    }

    class PublicRouteSections extends SectionsTable
    {
        public static int $queries = 0;

        public function __construct(private array $rows, private bool $isSectionTable = true) {}

        public function find(string $type = 'all', mixed ...$args): SelectQuery
        {
            if ($this->isSectionTable) {
                self::$queries++;
            }
            return new PublicRouteQuery($this->rows);
        }
    }

    class PublicRouteController extends SectionsController
    {
        public array $rows;

        public function fetchTable(?string $alias = null, array $options = []): Table
        {
            return new PublicRouteSections($alias === 'CakeStart.Sections' ? $this->rows : [], $alias === 'CakeStart.Sections');
        }

        public function render(?string $template = null, ?string $layout = null): Response
        {
            $section = $this->viewBuilder()->getVar('section');
            return $this->getResponse()->withStringBody($section->name);
        }
    }

    Configure::write('App.namespace', 'App');
    Configure::write('App.encoding', 'UTF-8');
    Configure::write('debug', false);
    Configure::write('CakeStart.Localization', ['enabled' => true, 'defaultLocale' => 'en', 'locales' => ['en' => 'English', 'ru' => 'Русский']]);
    Cache::setConfig('_cake_translations_', ['className' => 'Array']);
    Plugin::getCollection()->add(new CakeStartPlugin(['path' => dirname(__DIR__, 2) . DIRECTORY_SEPARATOR]));
    foreach (['en' => 'Home', 'de' => 'Startseite', 'ja' => 'ホーム', 'ru' => 'Главная'] as $locale => $label) {
        I18n::setLocale($locale);
        if (__d('cake_start', 'Home') !== $label) {
            throw new RuntimeException('Incorrect Home translation for ' . $locale);
        }
    }
    Router::fullBaseUrl('https://example.test');
    $rows = [];
    foreach ([
        [1, null, 'home', null, 'home', null, null, '', true],
        [2, null, '404', null, '404', null, null, '', true],
        [3, null, 'ru', 'ru', 'home', null, null, '', true],
        [4, 3, '404', null, '404', null, null, '', true],
        [5, 3, 'contact', null, 'regular', 'PublicRoutingSmoke', 'index', '', true],
        [6, 3, 'demo', null, 'regular', 'PublicRoutingSmoke', 'index', '', true],
        [7, 3, 'services', null, 'regular', 'PublicRoutingSmoke', null, '', true],
        [8, 3, 'docs', null, 'regular', 'PublicRoutingSmoke', 'item', '', true],
        [9, 3, 'optional', null, 'regular', 'PublicRoutingSmoke', 'optional', '', true],
        [10, 3, 'variadic', null, 'regular', 'PublicRoutingSmoke', 'variadic', '', true],
        [11, 3, 'json', null, 'regular', 'PublicRoutingSmoke', 'json', '', true],
        [12, 3, 'hidden', null, 'regular', null, null, '', false],
        [13, null, 'ja', 'ja', 'home', null, null, '', false],
        [14, 13, '404', null, '404', null, null, '', true],
        [15, 3, 'unknown', null, 'regular', 'NonexistentController', 'index', '', true],
        [16, 3, 'blog', null, 'regular', 'PublicResourceSmoke', null, '', true],
        [17, 3, 'catalog', null, 'regular', 'PublicResourceSmoke', null, '.html', true],
        [18, 3, 'nested', null, 'regular', null, null, '', true],
        [19, 18, 'child', null, 'regular', null, null, '', true],
        [20, null, 'docs', null, 'regular', 'PublicResourceSmoke', null, '', true],
        [21, 16, 'blocked', null, 'regular', null, null, '', false],
        [22, 20, 'blocked', null, 'regular', null, null, '', false],
        [23, 17, 'valid', null, 'regular', null, null, '', false],
        [24, null, 'admin', null, 'regular', null, null, '', true],
        [25, 24, 'child', null, 'regular', null, null, '', true],
        [26, 12, 'child', null, 'regular', null, null, '', true],
        [27, 18, 'admin', null, 'regular', null, null, '', true],
    ] as [$id, $parent, $slug, $locale, $type, $controller, $action, $suffix, $enabled]) {
        $rows[] = new Section([
            'id' => $id, 'parent_id' => $parent, 'slug' => $slug, 'locale' => $locale, 'page_type' => $type,
            'name' => (string)$id, 'title' => '', 'meta_title' => '', 'meta_description' => '', 'meta_keywords' => '',
            'controller' => $controller, 'action' => $action, 'prefix' => null, 'item_suffix' => $suffix, 'layout_id' => null,
            'priority' => $id, 'is_enabled' => $enabled, 'is_in_menu' => true, 'is_indexable' => $type !== '404',
        ], ['guard' => false]);
    }

    $cases = [
        ['/ru/contact/123', 404, '4'],
        ['/ru/demo/sdf', 404, '4'],
        ['/ru/services/asdasd', 404, '4'],
        ['/ru/docs/missing', 404, '4'],
        ['/ru/docs/valid/extra', 404, '4'],
        ['/ru/optional/one/two', 404, '4'],
        ['/ru/unknown/', 404, '4'],
        ['/ru/hidden/', 404, '4'],
        ['/ru/404', 404, '4'],
        ['/ru/404/', 404, '4'],
        ['/ja/missing', 404, '2'],
        ['/ru/contact', 301, '', '/ru/contact/'],
        ['/ru/contact?x=1&x=2', 301, '', '/ru/contact/?x=1&x=2'],
        ['/ru/contact/', 200, '5'],
        ['/ru/docs/valid/', 301, '', '/ru/docs/valid'],
        ['/ru/docs/valid', 200, '8'],
        ['/ru/blog/', 200, '16'],
        ['/ru/blog/valid', 200, '16'],
        ['/ru/blog/valid/', 301, '', '/ru/blog/valid'],
        ['/ru/blog/missing', 404, '4'],
        ['/ru/blog/valid/extra', 404, '4'],
        ['/ru/catalog/valid.html', 200, '17'],
        ['/ru/catalog/valid.html/', 301, '', '/ru/catalog/valid.html'],
        ['/ru/catalog/valid', 404, '4'],
        ['/ru/optional/', 200, '9'],
        ['/ru/optional/one', 200, '9'],
        ['/ru/variadic/one/two', 200, '10'],
        ['/ru/json', 200, '{"ok":true}'],
        ['/home/', 301, '', '/'],
        ['/ru', 301, '', '/ru/'],
        ['/ru/contact', 301, '', '/sub/ru/contact/', 'HEAD', '/sub'],
        ['/ru/contact/', 200, '5', null, 'GET', '/sub'],
        ['/ru/contact', 200, '5', null, 'POST'],
        ['/ru/nested/child/', 200, '19'],
        ['/ru/', 200, '3'],
        ['/home', 301, '', '/'],
        ['/docs/valid', 200, '20'],
        ['/docs/blocked', 404, '2'],
        ['/ru/blog/blocked', 404, '4'],
        ['/docs/blocked', 404, '2', null, 'GET', '', false],
        ['/admin/child/', 404, '2'],
        ['/admin/child/', 404, '2', null, 'GET', '', false],
        ['/ru/nested/admin/', 200, '27'],
        ['/ru/nested/child/', 200, '19', null, 'GET', '', false],
        ['/ru/nested/child/', 200, '19', null, 'GET', '', false, true],
        ['/ru/docs/valid?noindex=1', 200, '8'],
        ['/ru/docs/valid', 200, '8', null, 'GET', '/sub'],
    ];
    foreach ($cases as $case) {
        \App\Controller\PublicRoutingSmokeController::$lastContext = [];
        PublicRouteSections::$queries = 0;
        Configure::write('CakeStart.Localization.enabled', $case[6] ?? true);
        foreach ($rows as $row) {
            if ((int)$row->id === 12) {
                $row->set('is_enabled', $case[7] ?? false);
            }
        }
        [$url, $status, $body] = $case;
        $location = $case[3] ?? '';
        parse_str((string)parse_url($url, PHP_URL_QUERY), $query);
        $request = new ServerRequest(['uri' => new Uri($url), 'base' => $case[5] ?? '', 'query' => $query, 'environment' => ['REQUEST_METHOD' => $case[4] ?? 'GET']]);
        $router = (new ReflectionClass(PublicRouteController::class))->newInstanceWithoutConstructor();
        $router->rows = $rows;
        $router->setRequest($request);
        $router->setResponse(new Response());
        Router::setRequest($request);
        $container = ContainerFactory::create();
        $container->add(ServerRequest::class, $request);
        $container->add(ContainerInterface::class, $container);
        $container->addShared(ComponentRegistry::class, new ComponentRegistry($router, $container));
        $response = $router->view(trim($request->getUri()->getPath(), '/'), $container) ?? $router->render('view');
        if (PublicRouteSections::$queries !== 1) {
            throw new RuntimeException('Expected a single Sections query for ' . $url . ': ' . PublicRouteSections::$queries);
        }
        if ($response->getStatusCode() !== $status || (string)$response->getBody() !== $body
            || $response->getHeaderLine('Location') !== $location) {
            throw new RuntimeException('Unexpected routing result for ' . $url . ': ' . $response->getStatusCode() . ' ' . (string)$response->getBody() . ' ' . $response->getHeaderLine('Location'));
        }
        $expectedBreadcrumbs = match ($url) {
            '/ru/docs/valid', '/ru/docs/valid?noindex=1' => ['/ru/', '/ru/docs/', '/ru/docs/valid'],
            '/ru/blog/valid' => ['/ru/', '/ru/blog/', '/ru/blog/valid'],
            '/ru/catalog/valid.html' => ['/ru/', '/ru/catalog/', '/ru/catalog/valid.html'],
            '/ru/nested/child/' => ($case[6] ?? true) ? ['/ru/', '/ru/nested/', '/ru/nested/child/'] : ['/', '/ru/', '/ru/nested/', '/ru/nested/child/'],
            '/docs/valid' => ['/', '/docs/', '/docs/valid'],
            default => null,
        };
        if ($expectedBreadcrumbs !== null && array_column($router->viewBuilder()->getVar('breadcrumbs'), 'url') !== $expectedBreadcrumbs) {
            throw new RuntimeException('Incorrect Section breadcrumb URLs for ' . $url);
        }
        $crumbs = $router->viewBuilder()->getVar('breadcrumbs');
        if ($status === 200 && $crumbs) {
            $locale = $router->viewBuilder()->getVar('sectionLocale');
            $expectedHome = ($case[6] ?? true) ? ($locale === 'ru' ? 'Главная' : 'Home') : '1';
            if ($crumbs[0]['title'] !== $expectedHome) {
                throw new RuntimeException('Incorrect localized root breadcrumb for ' . $url);
            }
        }
        $menu = array_map(static fn($item): int => (int)$item->id, $router->viewBuilder()->getVar('navigation') ?? []);
        if (array_intersect(($case[7] ?? false) ? [24, 25] : [24, 25, 26], $menu)) {
            throw new RuntimeException('Unreachable branch leaked into navigation: ' . $url);
        }
        if (($case[7] ?? false) && !in_array(26, $menu, true)) {
            throw new RuntimeException('Re-enabled branch missing in legacy navigation.');
        }
        if (!($case[6] ?? true) && $status === 200 && !in_array(27, $menu, true)) {
            throw new RuntimeException('Nested admin slug missing in legacy navigation.');
        }
        $hostContext = \App\Controller\PublicRoutingSmokeController::$lastContext;
        if ($status === 200 && $hostContext !== []) {
            $view = $router->createView();
            $api = $view->loadHelper('CakeStart.CakeStart');
            if ($hostContext !== ['crumbs' => $api->breadcrumbs(), 'meta' => $api->meta(), 'languages' => $api->languages()]) {
                throw new RuntimeException('Host and layout context differ for ' . $url);
            }
        }
        if ($url === '/ru/docs/valid?noindex=1' && !str_contains($response->getHeaderLine('X-Robots-Tag'), 'noindex')) {
            throw new RuntimeException('Resource noindex header missing');
        }
        if ($status === 404 && (!str_contains($response->getHeaderLine('X-Robots-Tag'), 'noindex')
            || ($router->viewBuilder()->getVar('pageMeta')['canonical'] ?? null) !== null)) {
            throw new RuntimeException('Incorrect 404 SEO for ' . $url);
        }
    }

    echo 'Public routing smoke test passed (' . count($cases) . " cases).\n";
}
