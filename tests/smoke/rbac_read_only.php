<?php
declare(strict_types=1);

require getcwd() . '/vendor/autoload.php';

use Cake\Http\ServerRequest;
use CakeStart\Service\Permission\PermissionService;

$service = new PermissionService();
$read = ['users.index', 'users.permissions', 'roles.index', 'roles.view', 'permissions.index'];
$write = ['users.add', 'users.edit', 'users.toggle', 'users.delete', 'roles.add', 'roles.edit',
    'roles.toggle', 'roles.delete', 'permissions.add', 'permissions.edit', 'permissions.toggle', 'permissions.delete'];
$grants = [];
foreach (array_merge($read, $write, ['sections.edit']) as $code) {
    $grants['admin.cakestart.' . $code] = ['type' => 'url', 'scope' => 'all'];
}
$cache = new ReflectionProperty(PermissionService::class, 'cache');
$cache->setValue($service, [
    1 => ['is_enabled' => true, 'is_admin' => true, 'permissions' => []],
    2 => ['is_enabled' => true, 'is_admin' => false, 'permissions' => $grants],
    3 => ['is_enabled' => true, 'is_admin' => false, 'permissions' => []],
    4 => ['is_enabled' => false, 'is_admin' => false, 'permissions' => $grants],
    5 => ['is_enabled' => true, 'is_admin' => false, 'permissions' => [
        'admin.cakestart.users.index' => ['type' => 'ui', 'scope' => 'all'],
        'admin.cakestart.roles.index' => ['type' => 'url', 'scope' => 'none'],
    ]],
]);
$checks = 0;
$check = static function (bool $actual, bool $expected, string $label) use (&$checks): void {
    ++$checks;
    if ($actual !== $expected) {
        throw new RuntimeException($label);
    }
};
$request = static function (string $code, string $method): ServerRequest {
    [$controller, $action] = explode('.', $code);
    return new ServerRequest(['environment' => ['REQUEST_METHOD' => $method], 'params' => [
        'prefix' => 'Admin', 'plugin' => 'CakeStart', 'controller' => ucfirst($controller), 'action' => $action,
    ]]);
};
foreach (array_merge($read, $write) as $code) {
    foreach (['GET', 'HEAD', 'POST', 'PATCH', 'PUT', 'DELETE', 'OPTIONS'] as $method) {
        $req = $request($code, $method);
        $check($service->canRequest(1, $req), true, "Admin: $code $method");
        $check($service->canRequest(2, $req), in_array($code, $read, true) && in_array($method, ['GET', 'HEAD'], true), "Reader: $code $method");
        $check($service->canRequest(3, $req), false, "No grant: $code $method");
        $check($service->canRequest(4, $req), false, "Disabled: $code $method");
        $check($service->canRequest(5, $req), false, "Wrong type/deny: $code $method");
    }
    $req = $request($code, 'GET');
    $check($service->canRoute(2, $req->getAttribute('params'), $req), in_array($code, $read, true), "Route: $code");
}
$check($service->canRequest(2, $request('sections.edit', 'POST')), true, 'Unrelated route regression');
echo "RBAC read-only smoke passed ($checks checks).\n";
