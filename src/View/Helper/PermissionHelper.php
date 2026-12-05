<?php
declare(strict_types=1);

namespace CakeStart\View\Helper;

use Cake\View\Helper;
use CakeStart\Service\Permission\PermissionService;

class PermissionHelper extends Helper
{
    private ?PermissionService $permissionService = null;

    public function can(string $code): bool
    {
        return $this->scope($code) === PermissionService::SCOPE_ALL;
    }

    public function scope(string $code): string
    {
        $userId = $this->userId();
        return $userId ? $this->service()->scope($userId, $code) : PermissionService::SCOPE_NONE;
    }

    public function canRoute(array $url): bool
    {
        $userId = $this->userId();
        return $userId > 0 && $this->service()->canRoute($userId, $url, $this->getView()->getRequest());
    }

    public function isAdmin(): bool
    {
        $userId = $this->userId();
        return $userId > 0 && $this->service()->isAdmin($userId);
    }

    private function userId(): int
    {
        $identity = $this->getView()->getRequest()->getAttribute('identity');
        return $identity ? (int)$identity->getIdentifier() : 0;
    }

    private function service(): PermissionService
    {
        return $this->permissionService ??= new PermissionService();
    }
}
