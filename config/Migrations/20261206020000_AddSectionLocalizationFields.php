<?php
declare(strict_types=1);

use Migrations\BaseMigration;
use Migrations\Migration\IrreversibleMigrationException;

class AddSectionLocalizationFields extends BaseMigration
{
    public function up(): void
    {
        if (!$this->localizationSchemaExists()) {
            $this->execute(<<<'SQL'
                ALTER TABLE cs_sections
                    ADD COLUMN locale VARCHAR(35) DEFAULT NULL,
                    ADD COLUMN page_type VARCHAR(16) NOT NULL DEFAULT 'regular',
                    ADD COLUMN translation_parent_id INT UNSIGNED DEFAULT NULL,
                    ADD INDEX idx_cs_sections_translation_parent (translation_parent_id),
                    ADD CONSTRAINT fk_cs_sections_translation_parent
                        FOREIGN KEY (translation_parent_id) REFERENCES cs_sections (id) ON DELETE SET NULL
                SQL);
        }

        $this->execute("UPDATE cs_sections SET page_type = 'home' WHERE parent_id IS NULL AND slug = 'home'");
        $this->execute("UPDATE cs_sections SET page_type = '404' WHERE parent_id IS NULL AND slug = '404'");
    }

    /** MySQL DDL commits independently of the migration journal and backfill. */
    private function localizationSchemaExists(): bool
    {
        $columns = $this->fetchAll(<<<'SQL'
            SELECT COLUMN_NAME AS name, COLUMN_TYPE AS type, IS_NULLABLE AS nullable, COLUMN_DEFAULT AS default_value
            FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cs_sections'
                AND COLUMN_NAME IN ('locale', 'page_type', 'translation_parent_id')
            SQL);
        $indexes = $this->fetchAll(<<<'SQL'
            SELECT COLUMN_NAME AS name, NON_UNIQUE AS non_unique, SEQ_IN_INDEX AS position, SUB_PART AS prefix_length
            FROM information_schema.STATISTICS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cs_sections'
                AND INDEX_NAME = 'idx_cs_sections_translation_parent'
            SQL);
        $foreignKeys = $this->fetchAll(<<<'SQL'
            SELECT k.COLUMN_NAME AS name, k.REFERENCED_TABLE_SCHEMA AS target_schema,
                DATABASE() AS current_schema, k.REFERENCED_TABLE_NAME AS target_table,
                k.REFERENCED_COLUMN_NAME AS target_column, r.DELETE_RULE AS delete_rule
            FROM information_schema.KEY_COLUMN_USAGE k
            JOIN information_schema.REFERENTIAL_CONSTRAINTS r
                ON r.CONSTRAINT_SCHEMA = k.CONSTRAINT_SCHEMA AND r.CONSTRAINT_NAME = k.CONSTRAINT_NAME
                AND r.TABLE_NAME = k.TABLE_NAME
            WHERE k.TABLE_SCHEMA = DATABASE() AND k.TABLE_NAME = 'cs_sections'
                AND k.CONSTRAINT_NAME = 'fk_cs_sections_translation_parent'
            SQL);
        if (!$columns && !$indexes && !$foreignKeys) {
            return false;
        }

        $byName = array_column($columns, null, 'name');
        foreach (['locale' => ['varchar(35)', 'YES', null], 'page_type' => ['varchar(16)', 'NO', 'regular'],
            'translation_parent_id' => ['int unsigned', 'YES', null]] as $name => [$type, $nullable, $default]) {
            $column = $byName[$name] ?? null;
            $actualType = preg_replace('/^int\(\d+\) unsigned$/', 'int unsigned', (string)($column['type'] ?? ''));
            // MariaDB may quote string defaults and represent NULL as a string.
            $actualDefault = $column['default_value'] ?? null;
            if ($actualDefault === "'regular'") {
                $actualDefault = 'regular';
            } elseif ($actualDefault === 'NULL') {
                $actualDefault = null;
            }
            if (!$column || $actualType !== $type || $column['nullable'] !== $nullable || $actualDefault !== $default) {
                throw new \RuntimeException('Incomplete section localization migration: incompatible column ' . $name . '. Restore or repair the schema before retrying.');
            }
        }
        $index = $indexes[0] ?? [];
        if (count($indexes) !== 1 || ($index['name'] ?? null) !== 'translation_parent_id'
            || (int)($index['non_unique'] ?? 0) !== 1 || (int)($index['position'] ?? 0) !== 1
            || !array_key_exists('prefix_length', $index) || $index['prefix_length'] !== null) {
            throw new \RuntimeException('Incomplete section localization migration: incompatible idx_cs_sections_translation_parent index.');
        }
        $fk = $foreignKeys[0] ?? [];
        if (count($foreignKeys) !== 1 || ($fk['name'] ?? null) !== 'translation_parent_id'
            || ($fk['target_schema'] ?? null) !== ($fk['current_schema'] ?? null)
            || ($fk['target_table'] ?? null) !== 'cs_sections' || ($fk['target_column'] ?? null) !== 'id'
            || ($fk['delete_rule'] ?? null) !== 'SET NULL') {
            throw new \RuntimeException('Incomplete section localization migration: incompatible fk_cs_sections_translation_parent foreign key.');
        }

        return true;
    }

    public function down(): void
    {
        throw new IrreversibleMigrationException('Section localization metadata must be preserved.');
    }
}
