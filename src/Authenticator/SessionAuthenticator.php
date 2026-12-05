<?php
declare(strict_types=1);

namespace CakeStart\Authenticator;

use ArrayAccess;
use Authentication\Authenticator\Result;
use Authentication\Authenticator\ResultInterface;
use Authentication\Authenticator\SessionAuthenticator as BaseSessionAuthenticator;
use Cake\ORM\TableRegistry;
use Cake\Utility\Security;
use InvalidArgumentException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

class SessionAuthenticator extends BaseSessionAuthenticator
{
    public function authenticate(ServerRequestInterface $request): ResultInterface
    {
        $session = $request->getAttribute('session');
        $sessionKey = $this->getConfig('sessionKey');
        $stored = $session->read($sessionKey);

        if ($stored === null) {
            return new Result(null, Result::FAILURE_IDENTITY_NOT_FOUND);
        }

        if (is_array($stored) && is_int($stored['id'] ?? null) && $stored['id'] > 0
            && is_string($stored['fingerprint'] ?? null)) {
            $user = $this->findActiveUser($stored['id']);
            $fingerprint = $user !== null ? $this->fingerprint($user) : null;

            if ($fingerprint !== null && hash_equals($fingerprint, $stored['fingerprint'])) {
                return new Result($user, Result::SUCCESS);
            }
        }

        // Drop invalid and legacy identities without clearing unrelated session data.
        $session->delete($sessionKey);
        $session->delete($this->getConfig('impersonateSessionKey'));
        $session->renew();

        return new Result(null, Result::FAILURE_IDENTITY_NOT_FOUND);
    }

    public function persistIdentity(
        ServerRequestInterface $request,
        ResponseInterface $response,
        ArrayAccess|array $identity,
    ): array {
        $session = $request->getAttribute('session');
        if ($session->check($this->getConfig('sessionKey'))) {
            return ['request' => $request, 'response' => $response];
        }

        $id = filter_var($identity['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $fingerprint = $this->fingerprint($identity);
        if ($id === false || $fingerprint === null) {
            throw new InvalidArgumentException('Cannot persist an incomplete user identity.');
        }

        return parent::persistIdentity($request, $response, [
            'id' => $id,
            'fingerprint' => $fingerprint,
        ]);
    }

    protected function findActiveUser(int $id): ?ArrayAccess
    {
        $users = TableRegistry::getTableLocator()->get('CakeStart.Users');

        return $users->find('active')->where([$users->aliasField('id') => $id])->first();
    }

    private function fingerprint(ArrayAccess|array $user): ?string
    {
        $id = filter_var($user['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $password = $user['password'] ?? null;
        $loginKey = $user['login_key'] ?? null;

        if ($id === false || !is_string($password) || $password === ''
            || !is_string($loginKey) || $loginKey === '') {
            return null;
        }

        return hash_hmac('sha256', "CakeStart.session:$id:$password:$loginKey", Security::getSalt());
    }
}
