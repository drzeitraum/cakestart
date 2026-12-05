<?php
declare(strict_types=1);

namespace CakeStart\Controller\Admin;

class PermissionsController extends AppController
{
    public function index(): void
    {
        $query = $this->fetchTable('CakeStart.Permissions')->find()->orderBy(['Permissions.code' => 'ASC']);
        $code = $this->request->getQuery('code');
        if (is_string($code) && trim($code) !== '') $query->where(['Permissions.code LIKE' => '%' . trim($code) . '%']);
        $permissions = $this->paginate($query);
        $this->set(compact('permissions'));
    }

    public function add()
    {
        $permissions = $this->fetchTable('CakeStart.Permissions');
        $permission = $permissions->newEmptyEntity();
        $permission->type = 'url';
        $permission->is_enabled = true;

        if ($this->request->is('post')) {
            $data = $this->request->getData();
            if (is_string($data['code'] ?? null)) $data['code'] = strtolower(trim($data['code']));
            $permission = $permissions->patchEntity($permission, $data, ['fields' => ['code', 'type', 'description']]);

            if ($permissions->save($permission)) {
                $this->Flash->success(__('The permission has been added'));
                return $this->Modal->success(['action' => 'index']);
            }
            $this->Modal->invalid();
        }

        $this->set(compact('permission'));
        $this->render('action');
    }

    public function edit(int $id)
    {
        $permissions = $this->fetchTable('CakeStart.Permissions');
        $permission = $permissions->get($id);

        if ($this->request->is(['patch', 'post', 'put'])) {
            $permission = $permissions->patchEntity($permission, $this->request->getData(), ['fields' => ['description']]);

            if ($permissions->save($permission)) {
                $this->Flash->success(__('The permission has been saved'));
                return $this->Modal->success(['action' => 'index']);
            }
            $this->Modal->invalid();
        }

        $this->set(compact('permission'));
        $this->render('action');
    }

    public function toggle(int $id)
    {
        $this->request->allowMethod(['post']);
        if (!$this->Action->toggle('CakeStart.Permissions', $id)) return $this->response->withStatus(422);
        return $this->response->withStatus(204);
    }

    public function delete(int $id)
    {
        $table = $this->fetchTable('CakeStart.Permissions');
        $permission = $table->get($id);
        if ($this->request->is('post')) {
            $db = $table->getConnection();
            $db->transactional(function () use ($db, $table, $permission, $id): void {
                $db->execute('DELETE FROM cs_roles_permissions WHERE permission_id = ?', [$id], ['integer']);
                $db->execute('DELETE FROM cs_users_permissions WHERE permission_id = ?', [$id], ['integer']);
                $table->deleteOrFail($permission);
            });
            $this->Flash->success(__('The permission has been deleted'));
            return $this->Modal->success(['action' => 'index']);
        }
        $this->set('message', __('Delete this permission and all its assignments?'));
        $this->render('/element/action/delete');
    }
}
