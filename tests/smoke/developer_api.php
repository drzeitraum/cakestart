<?php
declare(strict_types=1);

require getcwd() . '/vendor/autoload.php';

use Cake\Core\Configure;
use Cake\Database\ExpressionInterface;
use Cake\Datasource\ResultSetDecorator;
use Cake\Datasource\ResultSetInterface;
use Cake\Http\ServerRequest;
use Cake\ORM\Locator\TableLocator;
use Cake\ORM\Query\SelectQuery;
use Cake\Routing\Router;
use Cake\View\View;
use CakeStart\Model\Entity\Section;
use CakeStart\Model\Table\SectionsTable;
use CakeStart\View\Helper\CakeStartHelper;

class ApiSmokeQuery extends SelectQuery
{
    public function __construct(private array $rows) {}

    public function where(ExpressionInterface|\Closure|array|string|null $conditions = null, array $types = [], bool $overwrite = false)
    {
        return $this;
    }

    public function all(): ResultSetInterface
    {
        return new ResultSetDecorator($this->rows);
    }
}

class ApiSmokeSections extends SectionsTable
{
    public int $queries = 0;

    public function __construct(private array $rows) {}

    public function find(string $type = 'all', mixed ...$args): SelectQuery
    {
        $this->queries++;

        return new ApiSmokeQuery($this->rows);
    }
}

Configure::write('App.namespace', 'App');
Configure::write('App.encoding', 'UTF-8');
Configure::write('CakeStart.Localization.defaultLocale', 'en');

$makeSection = static fn(int $id, ?int $parent, string $slug, bool $menu = true, bool $enabled = true): Section =>
    new Section(['id' => $id, 'parent_id' => $parent, 'slug' => $slug, 'name' => ucfirst($slug),
        'priority' => $id, 'is_enabled' => $enabled, 'is_in_menu' => $menu,
        'locale' => null, 'page_type' => 'regular'], ['guard' => false]);

$home = $makeSection(1, null, 'de', false);
$docs = $makeSection(2, 1, 'docs');
$child = $makeSection(3, 2, 'api');
$privacy = $makeSection(4, 1, 'privacy', false);
$blog = $makeSection(5, 1, 'blog');
$pages = [];
foreach ([$home, $docs, $child, $privacy, $blog] as $i => $section) {
    $pages[$section->id] = ['section' => $section, 'url' => ['/de/', '/de/docs/', '/de/docs/api/', '/de/privacy/', '/de/blog/'][$i]];
}
$request = (new ServerRequest(['base' => '/site']))->withAttribute('sectionPages', $pages);
Router::setRequest($request);
$view = new View($request);
$meta = ['title' => 'API', 'canonical' => 'https://example.test/site/de/docs/api/', 'hreflang' => ['de' => 'https://example.test/site/de/docs/api/']];
$view->set([
    'section' => $child, 'sectionLocale' => 'de', 'sectionHome' => ['id' => 1, 'url' => '/de/'],
    'breadcrumbs' => [['id' => 1, 'title' => 'Deutsch', 'url' => '/de/'], ['id' => 2, 'title' => 'Docs', 'url' => '/de/docs/'], ['id' => 3, 'title' => 'API', 'url' => '/de/docs/api/']],
    'pageMeta' => $meta, 'languageLinks' => ['en' => ['label' => 'English', 'url' => '/docs/api/', 'current' => false]],
    'sectionCells' => ['example'],
]);
$helper = $view->loadHelper('CakeStart.CakeStart');
$count = 0;
$check = static function (bool $ok, string $message) use (&$count): void {
    if (!$ok) {
        throw new RuntimeException($message);
    }
    $count++;
};
$check($helper instanceof CakeStartHelper && $view->CakeStart === $helper, 'Helper alias');
$check($helper->section() === $child, 'Current section');
$check($helper->locale() === 'de', 'Effective locale');
$check($helper->homeUrl() === '/site/de/', 'Home with base');
$check($helper->sectionUrl(4) === '/site/de/privacy/', 'Non-menu section URL');
$check($helper->sectionUrl(99) === null, 'Unavailable section');
$menu = $helper->navigation();
$check(array_column($menu, 'id') === [2, 5], 'Main menu filters and ordering');
$check($menu[0]['active'] && !$menu[0]['current'] && !$menu[1]['active'], 'Active ancestor');
$check($menu[0]['url'] === '/site/de/docs/', 'Canonical menu URL');
$check($helper->navigation(2)[0]['current'] && $helper->navigation(2)[0]['id'] === 3, 'Child menu');
$check($helper->navigation(99) === [], 'Unavailable parent');
$check($helper->breadcrumbs()[1]['url'] === '/site/de/docs/', 'Breadcrumb canonical URL');
$check(array_column($helper->breadcrumbs(), 'current') === [false, false, true], 'Current breadcrumb flag');
$check($helper->meta() === $meta, 'Resolved metadata');
$check($helper->languages()['en']['url'] === '/site/docs/api/', 'Language URL');
$check($helper->cells() === ['example'], 'Cell configuration');
$view->set('breadcrumbs', [...$view->get('breadcrumbs'), ['id' => null, 'title' => 'Article', 'url' => '/de/docs/api/item']]);
$check($helper->breadcrumbs()[3] === ['id' => null, 'title' => 'Article', 'url' => '/site/de/docs/api/item', 'current' => true], 'Resource breadcrumb');
$check(array_column($helper->breadcrumbs(), 'current') === [false, false, false, true], 'Resource is the only current breadcrumb');
$empty = new CakeStartHelper(new View($request));
$check($empty->section() === null && $empty->navigation() === [] && $empty->meta() === [], 'No Section context');

// Single-language compatibility: use the real tree builder with an isolated ORM query.
$request = new ServerRequest(['base' => '']);
Router::setRequest($request);
$legacy = new View($request);
$legacyHome = $makeSection(10, null, 'home');
$legacyDocs = $makeSection(11, null, 'docs');
$legacyChild = $makeSection(12, 11, 'child');
$legacyPrivacy = $makeSection(13, null, 'privacy', false);
$disabled = $makeSection(14, null, 'disabled', true, false);
$unreachable = $makeSection(15, 14, 'unreachable');
$error = $makeSection(16, null, '404');
$occupied = $makeSection(17, 11, 'article', true, false);
$reserved = $makeSection(18, null, 'admin');
$reservedChild = $makeSection(19, 18, 'child');
$nestedAdmin = $makeSection(20, 11, 'admin');
$table = new ApiSmokeSections([$legacyHome, $legacyDocs, $legacyChild, $legacyPrivacy, $disabled, $unreachable, $error, $occupied, $reserved, $reservedChild, $nestedAdmin]);
$locator = new TableLocator();
$locator->set('CakeStart.Sections', $table);
$legacy->set(['section' => $legacyChild, 'sectionLocale' => 'en', 'sectionHome' => ['id' => 10, 'url' => '/'], 'breadcrumbs' => [
    ['id' => 10, 'title' => 'Home', 'url' => '/'], ['id' => 11, 'title' => 'Docs', 'url' => '/docs/'], ['id' => 12, 'title' => 'Child', 'url' => '/docs/child/'],
]]);
$api = new CakeStartHelper($legacy);
$api->setTableLocator($locator);
$menu = $api->navigation();
$check(array_column($menu, 'id') === [10, 11], 'Legacy main menu excludes hidden/error/unreachable');
$check($menu[0]['url'] === '/' && !$menu[0]['active'] && $menu[1]['active'], 'Legacy Home and ancestor');
$check($api->navigation(11)[0]['url'] === '/docs/child/', 'Legacy submenu');
$check($api->sectionUrl(13) === '/privacy/' && $api->sectionUrl(15) === null && $api->sectionUrl(16) === null, 'Legacy public URL policy');
$check($table->queries === 1, 'Legacy tree loaded once');
$check($api->sectionUrl(18) === null && $api->sectionUrl(19) === null, 'Reserved root and descendants excluded');
$check($api->sectionUrl(20) === '/docs/admin/', 'Nested admin remains reachable');
$reservedChild->patch(['controller' => 'Blog', 'action' => null, 'prefix' => null]);
$check($table->itemPath(19, 'article', 'Blog', [18 => $reserved, 19 => $reservedChild]) === null, 'No collection URL below reserved root');

// The public item API delegates to the existing Collection helper.
$legacyDocs->patch(['controller' => 'Blog', 'action' => null, 'prefix' => null, 'item_suffix' => '.html']);
$collection = $legacy->loadHelper('CakeStart.Collection');
$collection->setTableLocator($locator);
$item = new \Cake\ORM\Entity(['id' => 1, 'section_id' => 11, 'slug' => 'article', 'is_enabled' => true], ['source' => 'Blog', 'markNew' => false]);
Router::fullBaseUrl('https://example.test');
$check($api->itemUrl($item) === '/docs/article.html', 'Collection URL with suffix');
$check($api->itemUrl($item, true) === 'https://example.test/docs/article.html', 'Absolute collection URL');
$legacyDocs->set('item_suffix', '');
$check($api->itemUrl($item) === null, 'Disabled child reserves item slug');
$legacyDocs->set('item_suffix', '.html');
$check($api->itemUrl($item) === '/docs/article.html', 'Suffix avoids disabled child collision');
$item->set('is_enabled', false);
$check($api->itemUrl($item) === null, 'Disabled collection item');

echo "Developer API: $count checks passed.\n";
