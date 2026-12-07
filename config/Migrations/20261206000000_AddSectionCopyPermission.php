<?php
declare(strict_types=1);

use Migrations\BaseMigration;
use Migrations\Migration\IrreversibleMigrationException;

class AddSectionCopyPermission extends BaseMigration
{
    public function up(): void
    {
        $code = 'admin.cakestart.sections.copy';
        $this->execute(
            "INSERT INTO cs_permissions (code, type, description, is_enabled)
             SELECT ?, 'url', ?, 1 WHERE NOT EXISTS (SELECT 1 FROM cs_permissions WHERE code = ?)",
            [$code, 'Copy sections and branches', $code]
        );
    }

    public function down(): void
    {
        throw new IrreversibleMigrationException('Existing catalog entries and grants must be preserved.');
    }
}
