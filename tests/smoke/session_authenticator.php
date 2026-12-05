<?php
declare(strict_types=1);

use Cake\Http\Session;
use Cake\Utility\Security;
use CakeStart\Authenticator\SessionAuthenticator;
use Laminas\Diactoros\Response;
use Laminas\Diactoros\ServerRequest;

require getcwd() . '/vendor/autoload.php';

class TestSession extends Session
{
    public array $data = [];
    public int $renewals = 0;

    public function __construct() {}

    public function read(?string $name = null, mixed $default = null): mixed
    {
        return $name === null ? $this->data : ($this->data[$name] ?? $default);
    }

    public function check(?string $name = null): bool
    {
        return isset($this->data[$name]);
    }

    public function write(array|string $name, mixed $value = null): void
    {
        $this->data = array_replace($this->data, is_array($name) ? $name : [$name => $value]);
    }

    public function delete(string $name): void
    {
        unset($this->data[$name]);
    }

    public function renew(): void
    {
        $this->renewals++;
    }
}

class TestAuthenticator extends SessionAuthenticator
{
    public ?ArrayAccess $user = null;
    public int $lookups = 0;

    protected function findActiveUser(int $id): ?ArrayAccess
    {
        $this->lookups++;
        return (int)($this->user['id'] ?? 0) === $id ? $this->user : null;
    }
}

function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

Security::setSalt('session-authenticator-smoke-test-only');
$auth = new TestAuthenticator();
$auth->user = new ArrayObject([
    'id' => 1, 'username' => 'admin', 'password' => 'test-hash-1', 'login_key' => 'test-key-1',
]);
$response = new Response();
$session = new TestSession();
$session->write('Other', 'keep');
$request = (new ServerRequest())->withAttribute('session', $session);

check(!$auth->authenticate($request)->isValid() && $auth->lookups === 0, 'Guests must not query users');
$auth->persistIdentity($request, $response, $auth->user);
$stored = $session->read('Auth');
check(array_keys($stored) === ['id', 'fingerprint'] && $stored['id'] === 1, 'Store only the ID and fingerprint');
check($session->renewals === 1, 'Login must renew the session');
check($auth->authenticate($request)->isValid(), 'Valid session rejected');
$auth->user['username'] = 'updated';
check($auth->authenticate($request)->getData()['username'] === 'updated', 'Identity must be fresh');
$auth->persistIdentity($request, $response, $auth->user);
check($session->renewals === 1, 'Normal requests must not renew the session');

$second = new TestSession();
$secondRequest = (new ServerRequest())->withAttribute('session', $second);
$auth->persistIdentity($secondRequest, $response, $auth->user);
$auth->user['password'] = 'test-hash-2';
check(!$auth->authenticate($request)->isValid() && !$session->check('Auth'), 'Password change must revoke the first session');
check(!$auth->authenticate($secondRequest)->isValid() && !$second->check('Auth'), 'Password change must revoke the second session');
check($session->read('Other') === 'keep' && $session->renewals === 2, 'Revocation must preserve unrelated data and renew the session');

$auth->persistIdentity($request, $response, $auth->user);
$auth->user['login_key'] = 'test-key-2';
check(!$auth->authenticate($request)->isValid(), 'Personal key rotation must revoke old sessions');
$auth->persistIdentity($request, $response, $auth->user);
$auth->user = null;
check(!$auth->authenticate($request)->isValid(), 'Missing or disabled account/role must be rejected');
$session->write('Auth', new ArrayObject(['id' => 1]));
check(!$auth->authenticate($request)->isValid() && !$session->check('Auth'), 'Legacy sessions must be rejected');
$session->write('Auth', ['id' => 1, 'fingerprint' => []]);
check(!$auth->authenticate($request)->isValid(), 'Malformed session must be rejected');
$auth->user = new ArrayObject(['id' => 1, 'password' => 'test-hash-2', 'login_key' => 'test-key-2']);
$auth->persistIdentity($request, $response, $auth->user);
$auth->clearIdentity($request, $response);
check(!$session->check('Auth'), 'Logout must clear the session');

echo "Session authenticator smoke test passed.\n";
