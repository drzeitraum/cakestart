<?php
declare(strict_types=1);

namespace CakeStart\Controller\Admin;

use Cake\Http\Exception\BadRequestException;
use Cake\Http\Exception\ForbiddenException;

class RolesController extends AppController
{
    public function index(): void
    {
        $roles = $this->paginate($this->fetchTable('CakeStart.Roles')->find()->orderBy(['Roles.id' => 'ASC']));
        $this->set(compact('roles'));
    }

    public function add()
    {
        $roles = $this->fetchTable('CakeStart.Roles');
        $role = $roles->newEmptyEntity();
        $role->is_enabled = true;

        if ($this->request->is('post')) {
            $data = $this->request->getData();
            if (is_string($data['code'] ?? null)) $data['code'] = strtolower(trim($data['code']));
            if (($data['code'] ?? null) === 'admin') throw new ForbiddenException();
            $role = $roles->patchEntity($role, $data, ['fields' => ['name', 'code', 'description']]);

            if ($roles->save($role)) {
                $this->Flash->success(__('The role has been added'));
                return $this->Modal->success(['action' => 'index']);
            }
            $this->Modal->invalid();
        }

        $this->set(compact('role'));
        $this->render('action');
    }

    public function edit(int $id)
    {
        $roles = $this->fetchTable('CakeStart.Roles');
        $role = $roles->get($id);

        if ($this->request->is(['patch', 'post', 'put'])) {
            $data = $this->request->getData();
            if (is_string($data['code'] ?? null)) $data['code'] = strtolower(trim($data['code']));
            if ($role->code === 'admin') {
                $data['code'] = 'admin';
            } elseif (($data['code'] ?? null) === 'admin') {
                throw new ForbiddenException();
            }
            $role = $roles->patchEntity($role, $data, ['fields' => ['name', 'code', 'description']]);

            if ($roles->save($role)) {
                $this->Flash->success(__('The role has been saved'));
                return $this->Modal->success(['action' => 'index']);
            }
            $this->Modal->invalid();
        }

        $this->set(compact('role'));
        $this->render('action');
    }

    public function view(int $id)
    {
        $role = $this->fetchTable('CakeStart.Roles')->get($id);
        $permissions = $this->fetchTable('CakeStart.Permissions')->find()->orderBy(['Permissions.code' => 'ASC'])->all()->toList();
        $db = $this->fetchTable('CakeStart.Roles')->getConnection();
        if ($this->request->is('post')) {
            if ($role->code === 'admin') throw new ForbiddenException();
            $allowed = $this->request->getData('allowed', []);
            if (!is_array($allowed) || $this->request->getData('complete') !== '1') throw new BadRequestException();
            $valid = [];
            foreach ($permissions as $permission) if ($permission->is_enabled) $valid[(int)$permission->id] = true;
            $selected = [];
            foreach ($allowed as $permissionId) {
                if (!is_scalar($permissionId) || !ctype_digit((string)$permissionId) || !isset($valid[(int)$permissionId])) throw new BadRequestException();
                $selected[(int)$permissionId] = true;
            }
            $db->transactional(function () use ($db, $id, $valid, $selected): void {
                // Preserve permissions that are disabled in the catalog.
                foreach ($valid as $permissionId => $_) {
                    $db->execute('DELETE FROM cs_roles_permissions WHERE role_id = ? AND permission_id = ?', [$id, $permissionId], ['integer', 'integer']);
                    if (isset($selected[$permissionId])) {
                        $db->execute('INSERT INTO cs_roles_permissions (role_id, permission_id, scope) VALUES (?, ?, ?)', [$id, $permissionId, 'all'], ['integer', 'integer', 'string']);
                    }
                }
            });
            $this->Flash->success(__('The role permissions have been saved'));
            return $this->redirect(['action' => 'view', $id]);
        }
        $scopes = [];
        foreach ($db->execute('SELECT permission_id, scope FROM cs_roles_permissions WHERE role_id = ?', [$id], ['integer'])->fetchAll('assoc') as $row) {
            $scopes[(int)$row['permission_id']] = $row['scope'];
        }
        $this->set(compact('role', 'permissions', 'scopes'));
    }

    public function toggle(int $id)
    {
        $this->request->allowMethod(['post']);
        $role = $this->fetchTable('CakeStart.Roles')->get($id);
        if ($role->code === 'admin') throw new ForbiddenException();

        if (!$this->Action->toggle('CakeStart.Roles', $id)) return $this->response->withStatus(422);
        return $this->response->withStatus(204);
    }

    public function delete(int $id)
    {
        $table = $this->fetchTable('CakeStart.Roles');
        $role = $table->get($id);
        if ($role->code === 'admin') throw new ForbiddenException();
        if ($this->request->is('post')) {
            $users = $this->fetchTable('CakeStart.Users');
            if ($users->exists(['role_id' => $id])) {
                $this->set('message', __('This role is assigned to users and cannot be deleted'));
                $this->Modal->invalid();
            } else {
                $db = $table->getConnection();
                $db->transactional(function () use ($db, $table, $role, $id): void {
                    $db->execute('DELETE FROM cs_roles_permissions WHERE role_id = ?', [$id], ['integer']);
                    $table->deleteOrFail($role);
                });
                $this->Flash->success(__('The role has been deleted'));
                return $this->Modal->success(['action' => 'index']);
            }
        }
        $this->render('/element/action/delete');
    }
}
