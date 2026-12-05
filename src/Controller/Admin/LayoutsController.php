<?php
declare(strict_types=1);

namespace CakeStart\Controller\Admin;

class LayoutsController extends AppController
{
    public function index()
    {
        $layouts = $this->fetchTable('CakeStart.Layouts')->find()->orderBy(['id' => 'ASC'])->all()->toArray();
        $tree = $this->buildTree($layouts);
        $this->set(compact('tree'));
    }

    public function add()
    {
        $layouts = $this->fetchTable('CakeStart.Layouts');
        $layout = $layouts->newEmptyEntity();
        $layout->is_enabled = true;

        if ($this->request->is('post')) {
            $layout = $layouts->patchEntity($layout, $this->request->getData(), ['fields' => ['name', 'parent_id', 'template'], 'associated' => []]);

            if ($layouts->save($layout)) {
                $this->Flash->success(__('The layout has been added'));
                return $this->Modal->success(['action' => 'index']);
            }

            $this->Modal->invalid();
        }

        $parents = $this->getParentOptions();
        $templates = $layouts->getTemplateOptions();
        $this->set(compact('layout', 'parents', 'templates'));
        $this->render('action');
    }

    public function edit(int $id)
    {
        $layouts = $this->fetchTable('CakeStart.Layouts');
        $layout = $layouts->get($id);

        if ($this->request->is(['patch', 'post', 'put'])) {
            $layout = $layouts->patchEntity($layout, $this->request->getData(), ['fields' => ['name', 'parent_id', 'template'], 'associated' => []]);

            if ($layouts->save($layout)) {
                $this->Flash->success(__('The layout has been saved'));
                return $this->Modal->success(['action' => 'index']);
            }

            $this->Modal->invalid();
        }

        $parents = $this->getParentOptions($layout->id);
        $templates = $layouts->getTemplateOptions();
        $this->set(compact('layout', 'parents', 'templates'));
        $this->render('action');
    }

    public function delete(int $id)
    {
        $layouts = $this->fetchTable('CakeStart.Layouts');
        $layout = $layouts->get($id);

        if ($this->request->is('post')) {
            if ($layouts->exists(['parent_id' => $id]) || $this->fetchTable('CakeStart.Sections')->exists(['layout_id' => $id])) {
                $this->Flash->error(__('Remove child layouts and section assignments first.'));
                return $this->Modal->success(['action' => 'index']);
            }
            if ($layouts->delete($layout)) {
                $this->Flash->success(__('The layout has been deleted'));
                return $this->Modal->success(['action' => 'index']);
            }

            $this->Flash->error(__('The layout could not be deleted'));
        }

        $this->render('/element/action/delete');
    }

    public function toggle(int $id)
    {
        $this->request->allowMethod(['post']);

        if (!$this->Action->toggle('CakeStart.Layouts', $id, 'is_enabled')) {
            return $this->response->withStatus(422);
        }

        return $this->response->withStatus(204);
    }

    private function buildTree(array $layouts, ?int $parentId = null): array
    {
        $tree = [];

        foreach ($layouts as $layout) {
            if ($layout->parent_id !== $parentId) continue;
            $layout->children = $this->buildTree($layouts, $layout->id);
            $tree[] = $layout;
        }

        return $tree;
    }

    private function getParentOptions(?int $excludeId = null): array
    {
        $layouts = $this->fetchTable('CakeStart.Layouts')->find()->orderBy(['id' => 'ASC'])->all()->toArray();
        $tree = $this->buildTree($layouts);
        $options = [];
        $this->flattenTree($tree, $options, $excludeId);
        return $options;
    }

    private function flattenTree(array $tree, array &$options, ?int $excludeId = null, int $level = 0): void
    {
        foreach ($tree as $layout) {
            if ($layout->id === $excludeId) continue;
            $options[$layout->id] = str_repeat('— ', $level) . $layout->name;
            $this->flattenTree($layout->children ?? [], $options, $excludeId, $level + 1);
        }
    }
}
