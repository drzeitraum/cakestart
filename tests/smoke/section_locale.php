<?php
declare(strict_types=1);

use Cake\Core\Configure;
use Cake\Database\ExpressionInterface;
use Cake\ORM\Association;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\Table;
use CakeStart\Model\Entity\Section;
use CakeStart\Model\Table\SectionsTable;
use CakeStart\Service\LocalizationService;

require getcwd() . '/vendor/autoload.php';

// Exercise language resolution with real entities and in-memory query results.
class LocaleQueryDouble extends SelectQuery
{
    private int $id;

    public function __construct(private array $rows) {}

    public function select(ExpressionInterface|Table|Association|Closure|array|string|float|int $fields = [], bool $overwrite = false)
    {
        return $this;
    }

    public function where(ExpressionInterface|Closure|array|string|null $conditions = null, array $types = [], bool $overwrite = false)
    {
        $this->id = (int)$conditions['id'];
        return $this;
    }

    public function first(): mixed
    {
        return $this->rows[$this->id] ?? null;
    }
}

class LocaleSectionsDouble extends SectionsTable
{
    public int $queries = 0;

    public function __construct(private array $rows) {}

    public function find(string $type = 'all', mixed ...$args): SelectQuery
    {
        $this->queries++;
        return new LocaleQueryDouble($this->rows);
    }
}

$rows = [];
foreach ([[1, null, null], [2, null, 'de'], [3, 2, null], [4, 3, null], [5, 3, 'ja'], [6, 7, null], [7, 6, null], [8, 999, null]] as [$id, $parent, $locale]) {
    $rows[$id] = new Section(['id' => $id, 'parent_id' => $parent, 'locale' => $locale], ['markNew' => false]);
}
$table = new LocaleSectionsDouble($rows);
$service = new LocalizationService($table);
Configure::write('CakeStart.Localization', ['enabled' => false, 'defaultLocale' => 'en']);
if ($service->localeFor($rows[4]) !== 'en' || $table->queries !== 0) {
    throw new RuntimeException('Disabled localization must not query ancestors.');
}
Configure::write('CakeStart.Localization.enabled', true);
foreach ([1 => 'en', 2 => 'de', 3 => 'de', 4 => 'de', 5 => 'ja'] as $id => $expected) {
    if ($service->localeFor($rows[$id]) !== $expected) {
        throw new RuntimeException('Incorrect locale for section ' . $id);
    }
}
foreach ([6, 8] as $id) {
    try {
        $service->localeFor($rows[$id]);
        throw new LogicException('Invalid hierarchy accepted.');
    } catch (RuntimeException $exception) {
        if (!in_array($exception->getMessage(), ['Circular section hierarchy.', 'Missing parent section.'], true)) {
            throw $exception;
        }
    }
}
$publicRows = [];
foreach ([
    [1, null, 'home', null, 'home', true],
    [2, null, '404', null, '404', true],
    [3, null, 'de', 'de', 'home', true],
    [4, 3, '404', null, '404', true],
    [5, 3, 'docs', null, 'regular', true],
    [6, null, 'ja', 'ja', 'home', false],
    [7, 6, '404', null, '404', true],
] as [$id, $parent, $slug, $locale, $type, $enabled]) {
    $publicRows[$id] = new Section([
        'id' => $id, 'parent_id' => $parent, 'slug' => $slug,
        'locale' => $locale, 'page_type' => $type, 'is_enabled' => $enabled,
    ], ['markNew' => false]);
}
$tree = $service->publicTree($publicRows);
if (count($tree) !== 5 || $tree[5]['locale'] !== 'de' || $tree[5]['path'] !== '/de/docs'
    || $service->systemPage($tree, 'de', '404')['path'] !== '/de/404'
    || $service->systemPage($tree, 'ja', '404') !== null) {
    throw new RuntimeException('Incorrect reachable language tree.');
}
if (!$service->hasUniqueSystemPages($publicRows)) {
    throw new RuntimeException('Valid roles rejected.');
}
$publicRows[3]->set('locale', 'en');
if ($service->hasUniqueSystemPages($publicRows)) {
    throw new RuntimeException('Conflicting ancestor locale accepted.');
}
$publicRows[3]->set('locale', 'de');
$publicRows[4]->set('parent_id', null);
if ($service->hasUniqueSystemPages($publicRows)) {
    throw new RuntimeException('Conflicting moved 404 accepted.');
}
$publicRows[4]->set('parent_id', 3);
$publicRows[6]->set('locale', 'de');
if ($service->hasUniqueSystemPages($publicRows)) {
    throw new RuntimeException('Conflicting disabled home accepted.');
}
$publicRows[6]->set('locale', 'ja');
$publicRows[6]->set('parent_id', 3);
if ($service->hasUniqueSystemPages($publicRows)) {
    throw new RuntimeException('Nested home accepted.');
}

echo "Section locale smoke test passed.\n";
