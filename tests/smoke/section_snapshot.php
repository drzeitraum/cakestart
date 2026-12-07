<?php
declare(strict_types=1);

require getcwd() . '/vendor/autoload.php';

use Cake\Cache\Cache;
use Cake\Cache\Engine\FileEngine;
use Cake\Core\Configure;
use Cake\Controller\ComponentRegistry;
use Cake\Controller\Controller;
use Cake\Database\StatementInterface;
use Cake\Database\Statement\Statement;
use Cake\Http\ServerRequest;
use Cake\ORM\Association;
use Cake\ORM\Query\UpdateQuery;
use Cake\ORM\Table;
use CakeStart\Controller\Component\ActionComponent;
use Cake\Database\Connection;
use Cake\Database\Driver\Mysql;
use Cake\Database\ExpressionInterface;
use Cake\Datasource\ResultSetDecorator;
use Cake\Datasource\ResultSetInterface;
use Cake\Event\Event;
use Cake\ORM\Query\SelectQuery;
use CakeStart\Model\Entity\Section;
use CakeStart\Model\Table\SectionsTable;
use CakeStart\Service\SectionSnapshot;

// Real CakePHP transaction callbacks, with a driver that performs no SQL.
class SnapshotSmokeDriver extends Mysql
{
    public function enabled(): bool { return true; }
    public function beginTransaction(): bool { return true; }
    public function commitTransaction(): bool { return true; }
    public function rollbackTransaction(): bool { return true; }
}

class SnapshotSmokeQuery extends SelectQuery
{
    public function __construct(private array $rows) {}
    public function orderBy(ExpressionInterface|Closure|array|string $fields, bool $overwrite = false) { return $this; }
    public function all(): ResultSetInterface { return new ResultSetDecorator($this->rows); }
}

class SnapshotSmokeTable extends SectionsTable
{
    public int $reads = 0;
    public function __construct(Connection $connection, public array $rows)
    {
        $this->setTable('cs_sections');
        $this->setConnection($connection);
    }
    public function find(string $type = 'all', mixed ...$args): SelectQuery
    {
        $this->reads++;
        return new SnapshotSmokeQuery($this->rows);
    }
}

// Exercise the actual flat-priority component with in-memory SQL results.
class SnapshotPrioritySelect extends SelectQuery
{
    private bool $asArrays = false;
    public function __construct(private array $rows) {}
    public function select(ExpressionInterface|Table|Association|Closure|array|string|float|int $fields = [], bool $overwrite = false) { return $this; }
    public function where(ExpressionInterface|Closure|array|string|null $conditions = null, array $types = [], bool $overwrite = false) { return $this; }
    public function disableHydration() { $this->asArrays = true; return $this; }
    public function count(): int { return count($this->rows); }
    public function all(): ResultSetInterface
    {
        return new ResultSetDecorator($this->asArrays ? array_map(static fn(Section $row): array => $row->toArray(), $this->rows) : $this->rows);
    }
}

class SnapshotPriorityStatement extends Statement
{
    public function __construct(private int $affected) {}
    public function rowCount(): int { return $this->affected; }
}

class SnapshotPriorityUpdate extends UpdateQuery
{
    private array $fields = [];
    private array $conditions = [];
    public function __construct(private SnapshotPriorityTable $table) {}
    public function set(\Cake\Database\Expression\QueryExpression|Closure|array|string $key, mixed $value = null, array|string $types = []) { $this->fields = $key; return $this; }
    public function where(ExpressionInterface|Closure|array|string|null $conditions = null, array $types = [], bool $overwrite = false) { $this->conditions += $conditions ?? []; return $this; }
    public function execute(): StatementInterface
    {
        foreach ($this->table->rows as $row) {
            if ($row->id === $this->conditions['id'] && $row->priority === $this->conditions['priority']) {
                $row->set('priority', $this->fields['priority']);
                return new SnapshotPriorityStatement(1);
            }
        }
        return new SnapshotPriorityStatement(0);
    }
}

class SnapshotPriorityTable extends SnapshotSmokeTable
{
    public function find(string $type = 'all', mixed ...$args): SelectQuery { return new SnapshotPrioritySelect($this->rows); }
    public function updateQuery(): UpdateQuery { return new SnapshotPriorityUpdate($this); }
    public function hasBehavior(string $name): bool { return false; }
}

$dir = sys_get_temp_dir() . '/cs-snapshot-' . bin2hex(random_bytes(6));
mkdir($dir, 0700);
$defaults = (require dirname(__DIR__, 2) . '/config/cakestart.php')['SectionCache'];
Cache::setConfig(SectionSnapshot::POOL, ['className' => FileEngine::class, 'path' => $dir, 'prefix' => 'test_', 'duration' => $defaults['ttl'], 'fallback' => false]);
Configure::write('CakeStart.SectionCache', $defaults);
Configure::write('App.encoding', 'UTF-8');
$checks = 0;
$check = static function (bool $ok, string $message) use (&$checks): void {
    if (!$ok) {
        throw new RuntimeException($message);
    }
    $checks++;
};
$newRow = static fn(string $name): Section => new Section(['id' => 1, 'name' => $name, 'slug' => 'home', 'parent_id' => null, 'is_enabled' => true], ['guard' => false, 'markNew' => false]);
$newConnection = static fn(string $database = 'test'): Connection => new Connection(['driver' => new SnapshotSmokeDriver(), 'name' => 'test', 'database' => $database]);
$writerConnection = $newConnection();
$readerConnection = $newConnection();
$writer = new SnapshotSmokeTable($writerConnection, [$newRow('Before')]);
$reader = new SnapshotSmokeTable($readerConnection, [$newRow('Before')]);
$readName = static fn(SnapshotSmokeTable $table): ?string => $table->publicSnapshot()[0]->name ?? null;

try {
    $check($defaults['enabled'] === true && $defaults['ttl'] === 86400, 'Shared cache defaults to enabled with 24-hour TTL');
    $check(Cache::getConfig(SectionSnapshot::POOL)['duration'] === 86400, 'Default TTL is passed to the pool');
    $check($readName($reader) === 'Before' && $reader->reads === 1, 'Cold cache loads once');
    $check($readName($writer) === 'Before' && $writer->reads === 0, 'Warm cache shared across table instances');
    $row = $reader->publicSnapshot()[0];
    $row->set('name', 'Mutated in memory');
    $check($readName($reader) === 'Before' && $reader->reads === 1, 'Cached entities are not shared by reference');

    $writerConnection->begin();
    $writer->rows = [$newRow('After')];
    $writer->afterSave(new Event('Model.afterSave'), $writer->rows[0], new ArrayObject());
    $check($readName($writer) === 'After' && $writer->reads === 1, 'Transaction bypasses shared cache');
    $check($readName($reader) === 'Before' && $reader->reads === 1, 'No invalidation before commit');
    $writerConnection->commit();
    $reader->rows = $writer->rows;
    $check($readName($reader) === 'After' && $reader->reads === 2, 'Commit invalidates shared snapshot');

    $writerConnection->begin();
    $writerConnection->begin();
    $writer->rows = [$newRow('Moved')];
    $writer->afterSave(new Event('Model.afterSave'), $writer->rows[0], new ArrayObject());
    $writerConnection->commit();
    $check($readName($reader) === 'After' && $reader->reads === 2, 'Nested commit does not invalidate early');
    $writerConnection->rollback();
    $check($readName($reader) === 'After' && $reader->reads === 2, 'Rollback leaves committed snapshot intact');

    $writerConnection->begin();
    $writerConnection->begin();
    $writer->afterSave(new Event('Model.afterSave'), $writer->rows[0], new ArrayObject());
    $writerConnection->commit();
    $writerConnection->commit();
    $reader->rows = $writer->rows;
    $check($readName($reader) === 'Moved' && $reader->reads === 3, 'Outermost commit invalidates after branch write');

    $writer->afterDelete(new Event('Model.afterDelete'), $writer->rows[0], new ArrayObject());
    $reader->rows = [];
    $check($reader->publicSnapshot() === [] && $reader->reads === 4, 'Delete invalidates');
    $check($reader->publicSnapshot() === [] && $reader->reads === 4, 'Empty snapshot cached');

    $other = new SnapshotSmokeTable($newConnection('another'), [$newRow('Other DB')]);
    $check($readName($other) === 'Other DB' && $other->reads === 1, 'Database namespaces isolated');
    $check($reader->publicSnapshot() === [] && $reader->reads === 4, 'Other database does not overwrite cache');

    $writer->invalidatePublicSnapshot();
    $reader->rows = [$newRow('External update')];
    $check($readName($reader) === 'External update' && $reader->reads === 5, 'Explicit invalidation');
    Cache::clearAll();
    $check($readName($reader) === 'External update' && $reader->reads === 6, 'Global clear includes Sections pool');

    // Simulate a slow reader that loaded the old generation while a writer committed.
    $check(SectionSnapshot::remember('race', static function (): array {
        SectionSnapshot::invalidate('race');
        return ['old'];
    }) === ['old'], 'In-flight reader may finish with its snapshot');
    $check(SectionSnapshot::remember('race', static fn(): array => ['new']) === ['new'], 'Old reader cannot republish invalid generation');
    $check(SectionSnapshot::remember('race', static fn(): array => ['wrong']) === ['new'], 'New generation remains warm');

    // The writer uses the real ActionComponent and real Connection callbacks.
    // The reader's rows simulate committed database visibility, not SQL execution.
    $priorityRows = static fn(int $first, int $second): array => [
        new Section(['id' => 1, 'priority' => $first], ['guard' => false]),
        new Section(['id' => 2, 'priority' => $second], ['guard' => false]),
    ];
    $priorityConnection = $newConnection('priority');
    $priorityWriter = new SnapshotPriorityTable($priorityConnection, $priorityRows(0, 1));
    $priorityReader = new SnapshotSmokeTable($newConnection('priority'), $priorityRows(0, 1));
    $priorities = static fn(SnapshotSmokeTable $table): array => array_map(static fn(Section $row): int => $row->priority, $table->publicSnapshot());
    $sort = static function (array $ids) use ($priorityWriter): bool {
        $request = new ServerRequest(['environment' => ['REQUEST_METHOD' => 'POST'], 'post' => ['sorts' => $ids]]);
        $controller = new class($request, $priorityWriter) extends Controller {
            public function __construct(ServerRequest $request, private Table $table) { parent::__construct($request, 'Sections'); }
            public function fetchTable(?string $alias = null, array $options = []): Table { return $this->table; }
        };
        return (new ActionComponent(new ComponentRegistry($controller)))->priority('CakeStart.Sections');
    };
    $check($priorities($priorityReader) === [0, 1] && $priorityReader->reads === 1, 'Warm priority snapshot');
    $check($sort([2, 1]), 'Flat sort succeeds');
    $priorityReader->rows = $priorityRows(1, 0);
    $check($priorities($priorityReader) === [1, 0] && $priorityReader->reads === 2, 'Flat sort invalidates after commit');
    $check($sort([2, 1]) && $priorities($priorityReader) === [1, 0] && $priorityReader->reads === 2, 'No-op sort preserves snapshot');
    $priorityConnection->begin();
    $check($sort([1, 2]), 'Flat sort inside outer transaction');
    $check($priorities($priorityReader) === [1, 0] && $priorityReader->reads === 2, 'Flat sort waits for outer commit');
    $priorityConnection->rollback();
    $priorityWriter->rows = $priorityRows(1, 0);
    $check($priorities($priorityReader) === [1, 0] && $priorityReader->reads === 2, 'Flat sort rollback preserves snapshot');
    $priorityConnection->begin();
    $check($sort([1, 2]), 'Flat sort before outer commit');
    $priorityConnection->commit();
    $priorityReader->rows = $priorityRows(0, 1);
    $check($priorities($priorityReader) === [0, 1] && $priorityReader->reads === 3, 'Flat sort outer commit refreshes snapshot');

    Configure::write('CakeStart.SectionCache.enabled', false);
    $reader->rows = [$newRow('Uncached')];
    $check($readName($reader) === 'Uncached' && $reader->reads === 7, 'Opt-out bypasses cache');
    Configure::write('CakeStart.SectionCache.enabled', true);
    Cache::drop(SectionSnapshot::POOL);
    $check($readName($reader) === 'Uncached' && $reader->reads === 8, 'Missing pool falls back to query');
    Cache::setConfig(SectionSnapshot::POOL, ['className' => 'Null']);
    $check($readName($reader) === 'Uncached' && $reader->reads === 9, 'Unavailable cache falls back to query');
} finally {
    Cache::drop(SectionSnapshot::POOL);
    foreach (glob($dir . '/*') ?: [] as $file) {
        unlink($file);
    }
    rmdir($dir);
}

echo "Section snapshot smoke passed ($checks checks).\n";
