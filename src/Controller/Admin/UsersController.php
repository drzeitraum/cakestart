<?php
declare(strict_types=1);

namespace CakeStart\Controller\Admin;

use Cake\Core\Configure;
use Cake\Event\EventInterface;
use Cake\Http\Response;
use Cake\Http\Exception\BadRequestException;
use Cake\Http\Exception\ForbiddenException;
use Cake\Http\Exception\NotFoundException;
use CakeStart\Service\Permission\PermissionService;
use CakeStart\Utility\LoginKey;

class UsersController extends AppController
{
    public function beforeFilter(EventInterface $event): void
    {
        parent::beforeFilter($event);
        $this->Authentication->allowUnauthenticated(['login']);
    }

    public function index()
    {
        $users = $this->paginate($this->fetchTable('CakeStart.Users')->find()
            ->select(['Users.id', 'Users.username', 'Users.role_id', 'Users.is_enabled'])
            ->contain(['Roles' => [
                'fields' => ['Roles.id', 'Roles.name', 'Roles.code', 'Roles.is_enabled'],
            ]])
            ->orderBy(['Users.id' => 'ASC']));
        $this->set(compact('users'));
    }

    public function add()
    {
        return $this->userForm();
    }

    public function edit(int $id)
    {
        return $this->userForm($id);
    }

    private function userForm(?int $id = null)
    {
        $users = $this->fetchTable('CakeStart.Users');
        $roles = $this->fetchTable('CakeStart.Roles')->find('list')->where(['is_enabled' => true])->orderBy(['name' => 'ASC'])->toArray();
        $user = $id === null ? $users->newEntity(['is_enabled' => true], ['validate' => false]) : $users->get($id);
        $isSelf = $id !== null && $id === $this->currentUserId();
        $this->setResponse($this->getResponse()->withHeader('Cache-Control', 'private, no-store')->withHeader('Referrer-Policy', 'no-referrer'));

        if ($this->request->is(['patch', 'post', 'put'])) {
            $data = array_intersect_key($this->request->getData(), array_flip(['username', 'role_id', 'credential']));
            $password = $data['credential'] ?? '';
            if (!is_string($password)) throw new BadRequestException();
            unset($data['credential']);
            if ($id === null || $password !== '') $data['password'] = $password;

            $regenerate = $id !== null && in_array($this->request->getData('regenerate_login_key'), [1, '1', true], true);
            $db = $users->getConnection();
            $saved = $db->transactional(function () use ($users, $id, $data, $isSelf, $regenerate, &$user): bool {
                $this->lockAdministrator();
                if ($id !== null) $user = $users->get($id);
                $values = $data;
                if ($isSelf) {
                    // An administrator cannot disable or demote their own account.
                    $values['role_id'] = $user->role_id;
                }
                $user = $users->patchEntity($user, $values);
                if ($regenerate) $user->set('login_key', LoginKey::generate());
                if (!$this->fetchTable('CakeStart.Roles')->exists(['id' => $user->role_id ?? 0, 'is_enabled' => true])) {
                    $user->setError('role_id', __('Select an enabled role'));
                }
                return !$user->hasErrors() && (bool)$users->save($user);
            });
            if ($saved) {
                if ($isSelf && ($password !== '' || $regenerate)) {
                    $loginPath = LoginKey::reauthenticationPath($user->login_key);
                    $this->Authentication->logout();
                    $this->Flash->success($password !== ''
                        ? __('Your password has been changed. Please sign in again.')
                        : __('Your personal login URL has been changed. Please sign in again.'));

                    return $this->Modal->success($loginPath);
                }

                $this->Flash->success($id === null ? __('The user has been added') : __('The user has been saved'));
                return $this->Modal->success(['action' => 'index']);
            }
            if ($id !== null) $user->set('login_key', $users->get($id)->login_key);
            if ($errors = $user->getError('password')) $user->setError('credential', $errors);
            $this->Modal->invalid();
        }

        $loginPath = !$user->isNew() && $user->login_key ? LoginKey::path(LoginKey::token($user->login_key)) : null;
        $this->set(compact('user', 'roles', 'isSelf', 'loginPath'));
        $this->render('action');
    }

    public function toggle(int $id)
    {
        $this->request->allowMethod(['post']);
        if ($id === $this->currentUserId()) throw new ForbiddenException(__('You cannot disable your own account'));

        $users = $this->fetchTable('CakeStart.Users');
        $users->getConnection()->transactional(function () use ($users, $id): void {
            $this->lockAdministrator();
            $user = $users->get($id);
            $user->is_enabled = !$user->is_enabled;
            $users->saveOrFail($user);
        });
        return $this->response->withStatus(204);
    }

    public function delete(int $id)
    {
        $users = $this->fetchTable('CakeStart.Users');
        $user = $users->get($id);
        if ($id === $this->currentUserId()) throw new ForbiddenException(__('You cannot delete your own account'));

        if ($this->request->is('post')) {
            $db = $users->getConnection();
            $db->transactional(function () use ($db, $users, $id): void {
                $this->lockAdministrator();
                $user = $users->get($id);
                $db->execute('DELETE FROM cs_users_permissions WHERE user_id = ?', [$id], ['integer']);
                $users->deleteOrFail($user);
            });
            $this->Flash->success(__('The user has been deleted'));
            return $this->Modal->success(['action' => 'index']);
        }
        $this->set(compact('user'));
        $this->render('/element/action/delete');
    }

    public function permissions(int $id)
    {
        $users = $this->fetchTable('CakeStart.Users');
        $user = $users->find()
            ->select(['Users.id', 'Users.username', 'Users.role_id', 'Users.is_enabled'])
            ->contain(['Roles' => [
                'fields' => ['Roles.id', 'Roles.name', 'Roles.code', 'Roles.is_enabled'],
            ]])
            ->where(['Users.id' => $id])
            ->firstOrFail();
        $permissions = $this->fetchTable('CakeStart.Permissions')->find()->orderBy(['code' => 'ASC'])->all()->toList();
        $isAdmin = $user->role?->code === PermissionService::ADMIN_ROLE;
        $db = $users->getConnection();

        if ($this->request->is('post')) {
            if ($isAdmin) throw new ForbiddenException();
            $scopes = $this->request->getData('scopes');
            $valid = [];
            foreach ($permissions as $permission) if ($permission->is_enabled) $valid[(int)$permission->id] = true;
            if (!is_array($scopes) || $this->request->getData('complete') !== '1' || array_diff_key($valid, $scopes) || array_diff_key($scopes, $valid)) throw new BadRequestException();
            foreach ($scopes as $scope) if (!in_array($scope, ['inherit', 'all', 'none'], true)) throw new BadRequestException();

            $db->transactional(function () use ($db, $users, $id, $scopes): void {
                $this->lockAdministrator();
                $current = $users->get($id, contain: ['Roles']);
                if ($current->role?->code === PermissionService::ADMIN_ROLE) throw new ForbiddenException();
                foreach ($scopes as $permissionId => $scope) {
                    $db->execute('DELETE FROM cs_users_permissions WHERE user_id = ? AND permission_id = ?', [$id, (int)$permissionId], ['integer', 'integer']);
                    if ($scope !== 'inherit') $db->execute('INSERT INTO cs_users_permissions (user_id, permission_id, scope) VALUES (?, ?, ?)', [$id, (int)$permissionId, $scope], ['integer', 'integer', 'string']);
                }
            });
            $this->Flash->success(__('The user permissions have been saved'));
            return $this->redirect(['action' => 'permissions', $id]);
        }

        $scopes = $roleScopes = [];
        foreach ($db->execute('SELECT permission_id, scope FROM cs_users_permissions WHERE user_id = ?', [$id], ['integer'])->fetchAll('assoc') as $row) $scopes[(int)$row['permission_id']] = $row['scope'];
        if ($user->role_id) {
            foreach ($db->execute('SELECT permission_id, scope FROM cs_roles_permissions WHERE role_id = ?', [(int)$user->role_id], ['integer'])->fetchAll('assoc') as $row) $roleScopes[(int)$row['permission_id']] = $row['scope'];
        }
        $this->set(compact('user', 'permissions', 'isAdmin', 'scopes', 'roleScopes'));
    }

    private function currentUserId(): int
    {
        return (int)$this->getRequest()->getAttribute('identity')->getIdentifier();
    }

    /** Serialize account changes and recheck the acting administrator inside the transaction. */
    private function lockAdministrator(): void
    {
        $db = $this->fetchTable('CakeStart.Users')->getConnection();
        $db->execute('SELECT id FROM cs_roles WHERE code = ? FOR UPDATE', [PermissionService::ADMIN_ROLE], ['string'])->fetch('assoc');
        if (!(new PermissionService())->isAdmin($this->currentUserId())) throw new ForbiddenException();
    }

    public function login(?string $key = null): ?Response
    {
        $this->request->allowMethod(['get', 'post']);
        if ($this->request->getUri()->getPath() !== LoginKey::path($key) || ($key !== null && !preg_match('/\A(?:[a-f0-9]{48}|[a-f0-9]{64})\z/', $key)) || !LoginKey::allowedPath($key)) {
            throw new NotFoundException();
        }

        $this->setResponse($this->getResponse()->withHeader('Cache-Control', 'private, no-store')->withHeader('Referrer-Policy', 'no-referrer'));
        if (LoginKey::mode() === 'personal') {
            $user = $this->fetchTable('CakeStart.Users')->find('personalLogin', selector: LoginKey::selector($key))->first();
            if (!$user) throw new NotFoundException();
            $identity = $this->request->getAttribute('identity');
            if ($identity && (int)$identity->getIdentifier() !== (int)$user->id) throw new NotFoundException();
        }

        if (!$this->request->is('post') && $this->request->getAttribute('identity')) {
            return $this->redirect('/admin');
        }

        $result = $this->Authentication->getResult();

        if ($result && $result->isValid()) {
            return $this->Authentication->redirectAfterLogin('/admin');
        }

        if ($this->request->is('post')) {
            $this->Flash->error(__('Invalid username or password'));
        }

        $this->viewBuilder()->setLayout('login');

        return null;
    }

    public function logout(): Response
    {
        $this->request->allowMethod(['post']);
        $this->Authentication->logout();

        $url = match (LoginKey::mode()) {
            'standard' => LoginKey::path(),
            'shared' => LoginKey::path((string)Configure::read('CakeStart.Auth.loginKey')),
            default => '/', // Do not disclose personal keys in logout redirects.
        };

        return $this->redirect($url);
    }
}
