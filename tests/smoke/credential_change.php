<?php
declare(strict_types=1);

use Cake\Core\Configure;
use Cake\Utility\Security;
use CakeStart\Utility\LoginKey;

require getcwd() . '/vendor/autoload.php';

Security::setSalt('credential-change-smoke-test-only');
$selector = str_repeat('a', 32);
$newSelector = str_repeat('b', 32);
$shared = str_repeat('c', 48);
Configure::write('CakeStart.Auth.loginKey', $shared);

$cases = [
    ['standard', $selector, '/admin/login'],
    ['shared', $selector, '/admin/login/' . $shared],
    ['personal', $selector, '/admin/login/' . LoginKey::token($selector)],
    ['personal', $newSelector, '/admin/login/' . LoginKey::token($newSelector)],
];

foreach ($cases as [$mode, $key, $expected]) {
    Configure::write('CakeStart.Auth.loginMode', $mode);
    $path = LoginKey::reauthenticationPath($key);
    if ($path !== $expected) {
        throw new RuntimeException('Unexpected reauthentication URL for ' . $mode);
    }
    $token = $mode === 'standard' ? null : substr($path, strlen('/admin/login/'));
    if (!LoginKey::allowedPath($token)) {
        throw new RuntimeException('Reauthentication URL is not accepted for ' . $mode);
    }
}

if (LoginKey::reauthenticationPath($selector) === LoginKey::reauthenticationPath($newSelector)) {
    throw new RuntimeException('Rotated personal selector must produce a different login URL.');
}

echo "Credential change login URL smoke test passed (4 cases).\n";
