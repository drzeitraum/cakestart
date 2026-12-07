<?php
declare(strict_types=1);

namespace {
    require getcwd() . '/vendor/autoload.php';
    if (!function_exists('__')) {
        require getcwd() . '/vendor/cakephp/cakephp/src/I18n/functions_global.php';
    }
}

namespace App\Controller {
    use Cake\Controller\Controller;
    use Cake\Http\Response;

    class SectionRouteSmokeController extends Controller
    {
        public function index(): Response
        {
            return $this->getResponse()->withType('text')->withStringBody('index');
        }

        public function view(string $slug): Response
        {
            return $this->getResponse()->withType('text')->withStringBody($slug);
        }
    }
}

namespace {
    use Cake\Cache\Cache;
    use Cake\Controller\ComponentRegistry;
    use Cake\Core\Configure;
    use Cake\Core\ContainerFactory;
    use Cake\Core\ContainerInterface;
    use Cake\Database\ExpressionInterface;
    use Cake\Datasource\ResultSetDecorator;
    use Cake\Datasource\ResultSetInterface;
    use Cake\Http\Exception\NotFoundException;
    use Cake\Http\Response;
    use Cake\Http\ServerRequest;
    use Cake\ORM\Query\SelectQuery;
    use Cake\ORM\Table;
    use Cake\Validation\Validator;
    use CakeStart\Controller\SectionsController;
    use CakeStart\Model\Table\LayoutsTable;
    use CakeStart\Model\Table\SectionsTable;
    use CakeStart\Utility\LoginKey;

    // Exercise the real routing code without connecting to a database.
    class SmokeSectionQuery extends SelectQuery
    {
        public function __construct(private array $rows)
        {
        }

        public function where(ExpressionInterface|\Closure|array|string|null $conditions = null, array $types = [], bool $overwrite = false)
        {
            $this->rows = array_values(array_filter($this->rows, static function ($row) use ($conditions) {
                foreach ($conditions as $key => $value) {
                    $field = str_replace(' IS', '', $key);
                    if ($row->$field !== $value) {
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

    class SmokeSectionTable extends SectionsTable
    {
        public function __construct(private array $rows)
        {
        }

        public function find(string $type = 'all', mixed ...$args): SelectQuery
        {
            return new SmokeSectionQuery($this->rows);
        }
    }

    class SmokeSectionRouter extends SectionsController
    {
        public array $rows = [];

        public function fetchTable(?string $alias = null, array $options = []): Table
        {
            return new SmokeSectionTable($alias === 'CakeStart.Sections' ? $this->rows : []);
        }
    }

    Configure::write('App.namespace', 'App');
    Configure::write('App.encoding', 'UTF-8');
    Configure::write('debug', true);
    Cache::setConfig('_cake_translations_', ['className' => 'Array']);

    $router = (new ReflectionClass(SmokeSectionRouter::class))->newInstanceWithoutConstructor();
    $router->setRequest(new ServerRequest(['url' => '/0/']));
    $router->setResponse(new Response());
    $container = ContainerFactory::create();
    $container->add(ServerRequest::class, $router->getRequest());
    $container->add(ContainerInterface::class, $container);
    $container->addShared(ComponentRegistry::class, new ComponentRegistry($router, $container));
    $row = static fn (int $id, string $slug, string $suffix = '') => (object)[
        'id' => $id, 'slug' => $slug, 'parent_id' => null, 'name' => $slug,
        'controller' => 'SectionRouteSmoke', 'prefix' => null, 'action' => null,
        'item_suffix' => $suffix, 'is_enabled' => true, 'is_in_menu' => true, 'is_indexable' => true,
        'locale' => null, 'page_type' => 'regular', 'translation_parent_id' => null,
    ];
    $router->rows = [$row(1, '0'), $row(2, 'catalog', '.html'), $row(3, 'plain')];
    foreach (['0/' => 'index', 'catalog/0.html' => '0', 'plain/0' => '0'] as $path => $expected) {
        $response = $router->view($path, $container);
        if (!$response || (string)$response->getBody() !== $expected) {
            throw new RuntimeException('Unexpected section response: ' . $path);
        }
    }
    foreach (['', 'catalog/.html', 'catalog/0'] as $path) {
        try {
            $router->view($path, $container);
            throw new RuntimeException('Invalid route accepted: ' . $path);
        } catch (NotFoundException) {
        }
    }
    $sections = (new ReflectionClass(SectionsTable::class))->newInstanceWithoutConstructor();
    if ($sections->itemPath(2, '0', 'SectionRouteSmoke', [2 => $router->rows[1]]) !== '/catalog/0.html') {
        throw new RuntimeException('Item URL does not match the route.');
    }

    // Test actual layout discovery and validation using temporary files.
    $directory = sys_get_temp_dir() . '/cakestart-layout-' . bin2hex(random_bytes(6));
    $paths = $directory . '/element/layouts';
    mkdir($paths . '/shop', 0700, true);
    mkdir($directory . '/plugin/CakeStart/element/layouts', 0700, true);
    $templates = [$paths . '/default.php', $paths . '/shop/item.php', $paths . '/notes.txt', $directory . '/plugin/CakeStart/element/layouts/override.php'];
    try {
        foreach ($templates as $file) {
            file_put_contents($file, '');
        }
        Configure::write('App.paths.templates', [$directory . '/']);
        $layouts = (new ReflectionClass(LayoutsTable::class))->newInstanceWithoutConstructor();
        $options = $layouts->getTemplateOptions();
        $validator = $layouts->validationDefault(new Validator());
        foreach (['default', 'shop/item', 'override'] as $name) {
            if (!isset($options[$name]) || $validator->validate(['template' => $name], false)) {
                throw new RuntimeException('Valid layout rejected: ' . $name);
            }
        }
        foreach (['missing', '../default', 'shop/../default', 'notes', 'default.php', ''] as $name) {
            if (isset($options[$name]) || !$validator->validate(['template' => $name], false)) {
                throw new RuntimeException('Invalid layout accepted: ' . $name);
            }
        }
    } finally {
        foreach ($templates as $file) {
            unlink($file);
        }
        foreach ([$paths . '/shop', $paths, dirname($paths), $directory . '/plugin/CakeStart/element/layouts', $directory . '/plugin/CakeStart/element', $directory . '/plugin/CakeStart', $directory . '/plugin', $directory] as $path) {
            rmdir($path);
        }
    }

    Configure::write('CakeStart.Auth.loginMode', 'shared');
    foreach ([str_repeat('a', 48), str_repeat('b', 64)] as $key) {
        Configure::write('CakeStart.Auth.loginKey', $key);
        if (!LoginKey::isSharedKey($key) || !LoginKey::allowedPath($key) || LoginKey::allowedPath(str_repeat('c', strlen($key)))) {
            throw new RuntimeException('Valid shared-key contract failed.');
        }
    }
    foreach ([null, '', str_repeat('A', 48), str_repeat('g', 64), str_repeat('a', 47), str_repeat('a', 65)] as $key) {
        Configure::write('CakeStart.Auth.loginKey', $key);
        if (LoginKey::isSharedKey($key) || LoginKey::allowedPath($key)) {
            throw new RuntimeException('Invalid shared key accepted.');
        }
    }

    echo "Audit regression smoke test passed (routing, item URLs, layout validation, shared keys).\n";
}
