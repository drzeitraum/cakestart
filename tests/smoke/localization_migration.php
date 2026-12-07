<?php
declare(strict_types=1);

require getcwd() . '/vendor/autoload.php';
require dirname(__DIR__, 2) . '/config/Migrations/20261206020000_AddSectionLocalizationFields.php';

class LocalizationMigrationSmoke extends AddSectionLocalizationFields
{
    public array $metadata = [];
    public array $statements = [];

    public function __construct() {}

    public function fetchAll(string $sql): array
    {
        foreach (['COLUMNS', 'STATISTICS', 'KEY_COLUMN_USAGE'] as $name) {
            if (str_contains($sql, 'information_schema.' . $name)) {
                return $this->metadata[$name] ?? [];
            }
        }
        throw new RuntimeException('Unexpected metadata query');
    }

    public function execute(string $sql, array $params = []): int
    {
        $this->statements[] = $sql;
        return 0;
    }
}

$test = new LocalizationMigrationSmoke();
$test->up();
if (count($test->statements) !== 3 || !str_contains($test->statements[0], 'ALTER TABLE')) {
    throw new RuntimeException('Fresh migration did not create schema and backfill.');
}
$complete = [
    'COLUMNS' => [
        ['name' => 'locale', 'type' => 'varchar(35)', 'nullable' => 'YES', 'default_value' => null],
        ['name' => 'page_type', 'type' => 'varchar(16)', 'nullable' => 'NO', 'default_value' => 'regular'],
        ['name' => 'translation_parent_id', 'type' => 'int unsigned', 'nullable' => 'YES', 'default_value' => null],
    ],
    'STATISTICS' => [['name' => 'translation_parent_id', 'non_unique' => 1, 'position' => 1, 'prefix_length' => null]],
    'KEY_COLUMN_USAGE' => [['name' => 'translation_parent_id', 'target_schema' => 'cms', 'current_schema' => 'cms',
        'target_table' => 'cs_sections', 'target_column' => 'id', 'delete_rule' => 'SET NULL']],
];
$test->metadata = $complete;
$test->statements = [];
$test->up();
if (count($test->statements) !== 2 || !str_contains($test->statements[0], "page_type = 'home'") || !str_contains($test->statements[1], "page_type = '404'")) {
    throw new RuntimeException('Interrupted migration did not resume backfill.');
}
foreach (array_keys($complete) as $part) {
    $test->metadata = $complete;
    $test->metadata[$part] = [];
    $test->statements = [];
    $rejected = false;
    try {
        $test->up();
    } catch (RuntimeException $error) {
        $rejected = str_contains($error->getMessage(), 'Incomplete section localization migration');
    }
    if (!$rejected || $test->statements !== []) {
        throw new RuntimeException('Partial schema accepted: ' . $part);
    }
}
$test->metadata = $complete;
$test->metadata['COLUMNS'][1]['default_value'] = 'wrong';
$rejected = false;
try { $test->up(); } catch (RuntimeException $error) { $rejected = str_contains($error->getMessage(), 'page_type'); }
if (!$rejected) { throw new RuntimeException('Wrong column definition accepted.'); }
echo "Localization migration smoke test passed (6 cases).\n";
