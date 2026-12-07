<?php
declare(strict_types=1);

use Migrations\BaseSeed;

class CakeStartInitialSeed extends BaseSeed
{
    public function run(): void
    {
        $this->addRole('admin', 'Administrator', 'Full administrative access');
        $newEditor = $this->addRole('editor', 'Editor', 'Content editor');

        $routes = [
            'dashboard' => ['index'],
            'layouts' => ['add', 'delete', 'edit', 'index', 'toggle'],
            'sectioncells' => ['add', 'delete', 'edit', 'index', 'meta', 'priority', 'toggle'],
            'sections' => ['add', 'delete', 'edit', 'index', 'priority', 'toggle', 'treepriority'],
            'tools' => ['sitemap', 'generatesitemap'],
        ];
        foreach ($routes as $controller => $actions) {
            foreach ($actions as $action) $this->addPermission("{$controller}.{$action}", 'url');
        }
        foreach ([
            'sections.copy' => 'Copy sections and branches',
            'users.index' => 'View users',
            'users.permissions' => 'View user permissions',
            'roles.index' => 'View roles',
            'roles.view' => 'View role permissions',
            'permissions.index' => 'View permission catalog',
        ] as $code => $description) {
            $this->addPermission($code, 'url', $description);
        }
        $this->addPermission('sections.editcontent', 'ui', 'Edit section content');
        $this->addPermission('sections.editseo', 'ui', 'Edit section SEO');

        // Preserve existing role assignments.
        if ($newEditor) {
            foreach (['dashboard.index', 'sections.index', 'sections.editcontent', 'sections.editseo',
                         'sectioncells.index', 'sectioncells.add', 'sectioncells.edit', 'sectioncells.meta',
                         'sectioncells.priority', 'sectioncells.toggle'] as $code) {
                $this->execute(
                    "INSERT INTO cs_roles_permissions (role_id, permission_id, scope)
                     SELECT r.id, p.id, 'all' FROM cs_roles r CROSS JOIN cs_permissions p
                     WHERE r.code = 'editor' AND p.code = ? AND p.is_enabled = 1",
                    ['admin.cakestart.' . $code]
                );
            }
        }

        $this->execute(
            "INSERT INTO cs_layouts (name, template, is_enabled, created, modified)
             SELECT 'Default', 'default', 1, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
             WHERE NOT EXISTS (SELECT 1 FROM cs_layouts WHERE parent_id IS NULL AND template = 'default')"
        );

        $this->addSection('home', 'Home', 'Welcome to CakeStart', '<h1>Welcome to CakeStart</h1>', true, 0);
        $this->addSection('404', '404', 'Page not found', '<h1>Page not found</h1><p>The requested page does not exist or has been moved.</p>', false, 1);
    }

    private function addRole(string $code, string $name, string $description): bool
    {
        return $this->execute(
                'INSERT INTO cs_roles (code, name, description, is_enabled)
             SELECT ?, ?, ?, 1 WHERE NOT EXISTS (SELECT 1 FROM cs_roles WHERE code = ?)',
                [$code, $name, $description, $code]
            ) > 0;
    }

    private function addPermission(string $code, string $type, ?string $description = null): void
    {
        $code = 'admin.cakestart.' . $code;
        $this->execute(
            'INSERT INTO cs_permissions (code, type, description, is_enabled)
             SELECT ?, ?, ?, 1 WHERE NOT EXISTS (SELECT 1 FROM cs_permissions WHERE code = ?)',
            [$code, $type, $description, $code]
        );
    }

    private function addSection(string $slug, string $name, string $title, string $content, bool $isPublic, int $priority): void
    {
        $flag = (int)$isPublic;
        $this->execute(
            "INSERT INTO cs_sections (layout_id, slug, name, title, content, page_type, is_enabled, is_in_menu, is_indexable, is_in_sitemap, priority, created, modified)
             SELECT (SELECT MIN(id) FROM cs_layouts WHERE parent_id IS NULL AND template = 'default'),
                 ?, ?, ?, ?, ?, 1, ?, ?, ?, ?, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
             WHERE NOT EXISTS (SELECT 1 FROM cs_sections WHERE parent_id IS NULL AND slug = ?)",
            [$slug, $name, $title, $content, $slug, $flag, $flag, $flag, $priority, $slug]
        );
    }
}
