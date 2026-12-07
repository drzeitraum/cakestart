<?php
declare(strict_types=1);

namespace CakeStart\Service\Permission;

use Cake\Database\Connection;
use Cake\Http\ServerRequest;
use Cake\ORM\TableRegistry;

class PermissionService
{
    public const SCOPE_ALL = 'all';
    public const SCOPE_NONE = 'none';
    public const ADMIN_ROLE = 'admin';

    private const RBAC_READ_ROUTES = [
        'admin.cakestart.users.index',
        'admin.cakestart.users.permissions',
        'admin.cakestart.roles.index',
        'admin.cakestart.roles.view',
        'admin.cakestart.permissions.index',
    ];

    private array $cache = [];

    public function can(int $userId, string $code): bool
    {
        return $this->scope($userId, $code) === self::SCOPE_ALL;
    }

    public function scope(int $userId, string $code): string
    {
        $data = $this->getUserPermissions($userId);
        if (!$data['is_enabled']) return self::SCOPE_NONE;
        if ($data['is_admin']) return self::SCOPE_ALL;

        return $data['permissions'][$this->normalizeCode($code)]['scope'] ?? self::SCOPE_NONE;
    }

    public function isAdmin(int $userId): bool
    {
        return $this->getUserPermissions($userId)['is_admin'];
    }

    public function canRequest(int $userId, ServerRequest $request): bool
    {
        $code = $this->codeFromRequest($request);
        if ($this->isRbacRoute($code) && !$this->isAdmin($userId)
            && !in_array($request->getMethod(), ['GET', 'HEAD'], true)) {
            return false;
        }

        return $this->canUrl($userId, $code);
    }

    public function canRoute(int $userId, array $url, ServerRequest $request): bool
    {
        return $this->canUrl($userId, $this->codeFromUrl($url, $request));
    }

    public function codeFromRequest(ServerRequest $request): string
    {
        return $this->routeCode([
            $request->getParam('prefix'), $request->getParam('plugin'),
            $request->getParam('controller'), $request->getParam('action'),
        ]);
    }

    public function codeFromUrl(array $url, ServerRequest $request): string
    {
        $param = static fn(string $key) => array_key_exists($key, $url) ? $url[$key] : $request->getParam($key);

        return $this->routeCode([
            $param('prefix'), $param('plugin'), $param('controller'), $url['action'] ?? 'index',
        ]);
    }

    /** Clear this instance after changing users, roles or permissions. */
    public function clear(): void
    {
        $this->cache = [];
    }

    private function canUrl(int $userId, string $code): bool
    {
        $data = $this->getUserPermissions($userId);
        if (!$data['is_enabled'] || $code === '') return false;
        if ($data['is_admin']) return true;

        // Only administrators may change accounts and permission assignments.
        if ($this->isRbacRoute($code) && !in_array($code, self::RBAC_READ_ROUTES, true)) {
            return false;
        }

        $permission = $data['permissions'][$code] ?? [];
        return ($permission['type'] ?? null) === 'url' && ($permission['scope'] ?? null) === self::SCOPE_ALL;
    }

    private function isRbacRoute(string $code): bool
    {
        foreach (['users', 'roles', 'permissions'] as $controller) {
            if (str_starts_with($code, 'admin.cakestart.' . $controller . '.')) {
                return true;
            }
        }

        return false;
    }

    private function routeCode(array $parts): string
    {
        // A route without a controller or action is not a permission code.
        if (!is_string($parts[2]) || $parts[2] === '' || !is_string($parts[3]) || $parts[3] === '') return '';
        $parts = array_filter($parts, static fn($part) => is_string($part) && $part !== '');

        return $this->normalizeCode(implode('.', $parts));
    }

    private function normalizeCode(string $code): string
    {
        return strtolower(str_replace(['/', '\\'], '.', trim($code)));
    }

    private function getUserPermissions(int $userId): array
    {
        if (isset($this->cache[$userId])) return $this->cache[$userId];

        $data = ['is_enabled' => false, 'is_admin' => false, 'permissions' => []];
        if ($userId <= 0) return $this->cache[$userId] = $data;

        $db = $this->connection();
        $user = $db->execute(
            'SELECT u.role_id, u.is_enabled, r.code AS role_code, r.is_enabled AS role_enabled
             FROM cs_users u LEFT JOIN cs_roles r ON r.id = u.role_id WHERE u.id = ?',
            [$userId], ['integer']
        )->fetch('assoc');

        if (!$user || !(bool)$user['is_enabled'] || !(bool)$user['role_enabled']) {
            return $this->cache[$userId] = $data;
        }

        $data['is_enabled'] = true;
        $data['is_admin'] = $user['role_code'] === self::ADMIN_ROLE;
        if ($data['is_admin']) return $this->cache[$userId] = $data;

        $rolePermissions = $db->execute(
            'SELECT p.code, p.type, rp.scope FROM cs_roles_permissions rp
             INNER JOIN cs_permissions p ON p.id = rp.permission_id WHERE rp.role_id = ? AND p.is_enabled = 1',
            [(int)$user['role_id']], ['integer']
        )->fetchAll('assoc');
        $userPermissions = $db->execute(
            'SELECT p.code, p.type, up.scope FROM cs_users_permissions up
             INNER JOIN cs_permissions p ON p.id = up.permission_id WHERE up.user_id = ? AND p.is_enabled = 1',
            [$userId], ['integer']
        )->fetchAll('assoc');

        // Personal rules override role rules; missing rules and unknown scopes deny access.
        foreach (array_merge($rolePermissions, $userPermissions) as $row) {
            $data['permissions'][$this->normalizeCode($row['code'])] = [
                'type' => $row['type'], 'scope' => $row['scope'] === self::SCOPE_ALL ? self::SCOPE_ALL : self::SCOPE_NONE,
            ];
        }

        return $this->cache[$userId] = $data;
    }

    protected function connection(): Connection
    {
        return TableRegistry::getTableLocator()->get('CakeStart.Users')->getConnection();
    }
}
