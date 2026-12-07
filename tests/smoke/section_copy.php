<?php
declare(strict_types=1);

use Psr\SimpleCache\CacheInterface;
use Cake\Database\Connection;
use Cake\Database\ExpressionInterface;
use Cake\Database\Expression\QueryExpression;
use Cake\Datasource\EntityInterface;
use Cake\Datasource\ResultSetDecorator;
use Cake\Datasource\ResultSetInterface;
use Cake\ORM\Association;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\Table;
use CakeStart\Model\Entity\Section;
use CakeStart\Model\Entity\SectionCell;
use CakeStart\Model\Table\SectionsTable;
use CakeStart\Model\Table\SectionCellsTable;
use CakeStart\Service\SectionCopyService;

require getcwd() . '/vendor/autoload.php';
if (!function_exists('__')) {
    require getcwd() . '/vendor/cakephp/cakephp/src/I18n/functions_global.php';
}

\Cake\Cache\Cache::setConfig('_cake_translations_', ['className' => 'Array']);

// Exercise the service with in-memory ORM doubles, without a database.
class CopyQuery extends SelectQuery
{
    public function __construct(private array $rows)
    {
    }

    public function select(ExpressionInterface|Table|Association|Closure|array|string|float|int $fields = [], bool $overwrite = false)
    {
        return $this;
    }

    public function where(ExpressionInterface|Closure|array|string|null $conditions = null, array $types = [], bool $overwrite = false)
    {
        $this->rows = array_filter($this->rows, static function ($row) use ($conditions): bool {
            foreach ($conditions as $key => $value) {
                $parts = explode(' ', $key);
                $actual = $row->get($parts[0]);
                if (($parts[1] ?? '') === 'IN' ? !in_array($actual, $value, true) : $actual !== $value) {
                    return false;
                }
            }
            return true;
        });
        return $this;
    }

    public function orderBy(ExpressionInterface|Closure|array|string $fields, bool $overwrite = false)
    {
        usort($this->rows, static function ($a, $b) use ($fields): int {
            foreach ($fields as $field => $direction) {
                $cmp = $a->get($field) <=> $b->get($field);
                if ($cmp) {
                    return $direction === 'DESC' ? -$cmp : $cmp;
                }
            }
            return 0;
        });
        return $this;
    }

    public function first(): mixed
    {
        return reset($this->rows) ?: null;
    }

    public function all(): ResultSetInterface
    {
        return new ResultSetDecorator(array_values($this->rows));
    }
}

class CopyConnection extends Connection
{
    public array $tables = [];

    public function __construct()
    {
    }

    public function transactional(Closure $callback): mixed
    {
        $snapshots = array_map(static fn($table) => $table->records, $this->tables);
        try {
            return $callback($this);
        } catch (Throwable $e) {
            foreach ($this->tables as $i => $table) {
                $table->records = $snapshots[$i];
            }
            throw $e;
        }
    }
}

trait CopyTableDouble
{
    public array $records = [];
    public ?int $failAtCount = null;

    public function __construct(private CopyConnection $db, private string $class, array $rows)
    {
        foreach ($rows as $data) {
            $this->records[$data['id']] = new $class($data, ['markNew' => false, 'markClean' => true]);
        }
        $db->tables[] = $this;
    }

    public function getConnection(): Connection
    {
        return $this->db;
    }

    public function get(mixed $primaryKey, array|string $finder = 'all', CacheInterface|string|null $cache = null, Closure|string|null $cacheKey = null, mixed ...$args): EntityInterface
    {
        return $this->records[$primaryKey];
    }

    public function find(string $type = 'all', mixed ...$args): SelectQuery
    {
        return new CopyQuery($this->records);
    }

    public function exists(QueryExpression|Closure|array|string|null $conditions): bool
    {
        return $this->find()->where($conditions)->first() !== null;
    }

    public function newEntity(array $data, array $options = []): EntityInterface
    {
        return new $this->class($data);
    }

    public function saveOrFail(EntityInterface $entity, array $options = []): EntityInterface
    {
        if ($this->failAtCount !== null && count($this->records) >= $this->failAtCount) {
            throw new RuntimeException('Simulated save failure');
        }
        if (!$entity->isNew() || $entity->get('id') !== null) {
            throw new RuntimeException('Copy attempted to update an existing record');
        }
        $id = max([0, ...array_keys($this->records)]) + 1;
        $entity->set('id', $id);
        $entity->setNew(false);
        $this->records[$id] = $entity;
        return $entity;
    }
}

class CopySections extends SectionsTable
{
    use CopyTableDouble;
}
class CopyCells extends SectionCellsTable
{
    use CopyTableDouble;
}

function checkCopy(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$db = new CopyConnection();
$sections = new CopySections($db, Section::class, [
    ['id' => 1, 'parent_id' => null, 'slug' => 'home', 'name' => 'Home', 'priority' => 0, 'is_enabled' => true],
    ['id' => 2, 'parent_id' => null, 'slug' => '404', 'name' => '404', 'priority' => 1, 'is_enabled' => true],
    ['id' => 3, 'parent_id' => null, 'slug' => 'catalog', 'name' => 'Catalog', 'priority' => 2, 'is_enabled' => true, 'layout_id' => 1, 'controller' => 'Products', 'content' => '<p>Catalog</p>', 'meta_title' => 'Catalog SEO'],
    ['id' => 4, 'parent_id' => 3, 'slug' => 'child', 'name' => 'Child', 'priority' => 5, 'is_enabled' => true],
    ['id' => 5, 'parent_id' => 4, 'slug' => 'deep', 'name' => 'Deep', 'priority' => 7, 'is_enabled' => false],
    ['id' => 6, 'parent_id' => null, 'slug' => 'de', 'name' => 'Deutsch', 'priority' => 3, 'is_enabled' => false],
]);
$cells = new CopyCells($db, SectionCell::class, [
    ['id' => 1, 'section_id' => 3, 'cell' => 'Hero', 'action' => 'display', 'template' => 'display', 'priority' => 1, 'is_enabled' => true, 'params' => ['title' => 'Welcome']],
    ['id' => 2, 'section_id' => 5, 'cell' => 'Hero', 'action' => 'display', 'template' => 'display', 'priority' => 2, 'is_enabled' => false, 'params' => null],
]);
$service = new SectionCopyService($sections, $cells);

$single = $service->copy(3, null, 'Catalog copy', 'catalog-copy');
checkCopy(count($sections->records) === 7 && count($cells->records) === 3, 'Single copy included descendants or omitted Cells');
checkCopy($single->id !== 3 && $single->is_enabled === false && $single->priority === 4, 'Single copy ID/status/priority');
checkCopy($single->controller === 'Products' && $single->content === '<p>Catalog</p>' && $single->meta_title === 'Catalog SEO', 'Settings/content/SEO not copied');
checkCopy($cells->records[3]->section_id === $single->id && $cells->records[3]->params === ['title' => 'Welcome'], 'Cell was not remapped');

$branch = $service->copy(3, 6, 'Katalog', 'catalog', true);
$child = $sections->records[$branch->id + 1];
$deep = $sections->records[$branch->id + 2];
checkCopy(count($sections->records) === 10 && count($cells->records) === 5, 'Branch copy count');
checkCopy($branch->parent_id === 6 && $child->parent_id === $branch->id && $deep->parent_id === $child->id, 'Parent remapping');
checkCopy($child->priority === 5 && $deep->priority === 7 && !$child->is_enabled && !$deep->is_enabled, 'Child status/order');
checkCopy($cells->records[5]->section_id === $deep->id && $cells->records[5]->params === null && !$cells->records[5]->is_enabled, 'Deep Cell was not copied correctly');
checkCopy($sections->records[3]->is_enabled && $sections->records[4]->parent_id === 3, 'Source changed');

foreach ([[3, 6, 'catalog'], [3, 3, 'self'], [3, 5, 'descendant'], [3, 999, 'missing'], [1, null, 'home'], [2, null, '404'], [3, null, 'admin']] as [$id, $parent, $slug]) {
    try {
        $service->copy($id, $parent, 'Invalid copy', $slug, true);
        throw new RuntimeException('Invalid destination accepted');
    } catch (DomainException $e) {
        checkCopy(count($sections->records) === 10 && count($cells->records) === 5, 'Invalid copy left records');
    }
}

$cells->failAtCount = 6;
try {
    $service->copy(3, null, 'Failure', 'failure', true);
    throw new LogicException('Expected save failure');
} catch (RuntimeException $e) {
    checkCopy($e->getMessage() === 'Simulated save failure', 'Unexpected exception');
    checkCopy(count($sections->records) === 10 && count($cells->records) === 5, 'Failed copy was not rolled back');
}

$cells->failAtCount = null;
$errorPage = $service->copy(2, 6, 'Seite nicht gefunden', '404');
checkCopy($errorPage->parent_id === 6 && $errorPage->slug === '404' && !$errorPage->is_enabled && !$errorPage->isSystem(), 'Nested error page copy');

// Translation copies use direct original IDs and remain unpublished.
\Cake\Core\Configure::write('CakeStart.Localization', [
    'enabled' => true, 'defaultLocale' => 'en',
    'locales' => ['en' => 'English', 'de' => 'Deutsch', 'ja' => '日本語', 'ru' => 'Русский'],
]);
$db = new CopyConnection();
$sections = new CopySections($db, Section::class, [
    ['id' => 1, 'parent_id' => null, 'slug' => 'home', 'locale' => null, 'page_type' => 'home', 'priority' => 0],
    ['id' => 2, 'parent_id' => null, 'slug' => '404', 'locale' => null, 'page_type' => '404', 'priority' => 1],
    ['id' => 3, 'parent_id' => null, 'slug' => 'docs', 'locale' => null, 'page_type' => 'regular', 'priority' => 2],
    ['id' => 9, 'parent_id' => null, 'slug' => 'de', 'locale' => 'de', 'page_type' => 'home', 'translation_parent_id' => 1, 'priority' => 3, 'is_enabled' => true, 'is_indexable' => true, 'is_in_sitemap' => true],
    ['id' => 10, 'parent_id' => 9, 'slug' => '404', 'locale' => null, 'page_type' => '404', 'translation_parent_id' => 2, 'priority' => 1],
    ['id' => 14, 'parent_id' => 9, 'slug' => 'docs', 'locale' => null, 'page_type' => 'regular', 'translation_parent_id' => 3, 'priority' => 2, 'is_indexable' => true],
    ['id' => 15, 'parent_id' => 9, 'slug' => 'extra', 'locale' => null, 'page_type' => 'regular', 'priority' => 3],
]);
$cells = new CopyCells($db, SectionCell::class, []);
$service = new SectionCopyService($sections, $cells);
$ja = $service->copy(9, null, '日本語', 'ja', true, 'ja');
$ja404 = $sections->records[$ja->id + 1];
$jaDocs = $sections->records[$ja->id + 2];
$jaExtra = $sections->records[$ja->id + 3];
checkCopy($ja->locale === 'ja' && $ja->page_type === 'home' && $ja->translation_parent_id === 1, 'Translation root metadata');
checkCopy($ja404->parent_id === $ja->id && $ja404->locale === null && $ja404->page_type === '404' && $ja404->translation_parent_id === 2, 'Translation 404 metadata');
checkCopy($jaDocs->translation_parent_id === 3 && $jaExtra->translation_parent_id === 15, 'Original ID preservation');
foreach ([$ja, $ja404, $jaDocs, $jaExtra] as $copy) {
    checkCopy(!$copy->is_enabled && !$copy->is_indexable && !$copy->is_in_sitemap, 'Translation publication flags');
}
foreach (['de', 'ja', 'en', 'invalid'] as $locale) {
    try {
        $service->copy(9, null, 'Invalid', 'invalid-' . $locale, true, $locale);
        throw new RuntimeException('Invalid translation accepted');
    } catch (DomainException $e) {
        checkCopy(count($sections->records) === 11, 'Invalid translation left records');
    }
}
$ru = $service->copy($ja->id, null, 'Русский', 'ru', true, 'ru');
checkCopy($ru->translation_parent_id === 1 && $sections->records[$ru->id + 2]->translation_parent_id === 3, 'Translation of translation must point to original');
$ordinary = $service->copy(9, null, 'Ordinary', 'ordinary', true);
checkCopy($ordinary->locale === null && $ordinary->translation_parent_id === null && $ordinary->page_type === null, 'Ordinary copy changed');

echo "Section copy smoke test passed.\n";
