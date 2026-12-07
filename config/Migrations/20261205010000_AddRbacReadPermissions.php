<?php
declare(strict_types=1);

use Migrations\BaseMigration;
use Migrations\Migration\IrreversibleMigrationException;

class AddRbacReadPermissions extends BaseMigration
{
    public function up(): void
    {
        $permissions = [
            'users.index' => 'View users',
            'users.permissions' => 'View user permissions',
            'roles.index' => 'View roles',
            'roles.view' => 'View role permissions',
            'permissions.index' => 'View permission catalog',
        ];

        foreach ($permissions as $code => $description) {
            $code = 'admin.cakestart.' . $code;
            $this->execute(
                "INSERT INTO cs_permissions (code, type, description, is_enabled)
                 SELECT ?, 'url', ?, 1 WHERE NOT EXISTS (SELECT 1 FROM cs_permissions WHERE code = ?)",
                [$code, $description, $code]
            );
        }
    }

    public function down(): void
    {
        throw new IrreversibleMigrationException('Existing catalog entries and grants must be preserved.');
    }
}
