<?php
declare(strict_types=1);

namespace CakeStart\Controller\Admin;

use Cake\Http\Exception\ForbiddenException;
use Cake\Log\Log;
use CakeStart\Service\Permission\PermissionService;

class SectionsController extends AppController
{
    public array $paginate = [
        'order' => ['priority' => 'asc', 'id' => 'desc'],
    ];

    private const SETTINGS_FIELDS = ['parent_id', 'name', 'slug', 'title', 'layout_id', 'controller', 'action', 'prefix', 'item_suffix', 'priority', 'is_in_menu'];
    private const SEO_FIELDS = ['meta_title', 'meta_keywords', 'meta_description', 'is_indexable', 'is_in_sitemap', 'sitemap_changefreq', 'sitemap_priority'];

    private function editPermissions(): array
    {
        $request = $this->getRequest();
        $identity = $request->getAttribute('identity');
        $userId = $identity ? (int)$identity->getIdentifier() : 0;
        $service = new PermissionService();

        return [
            'canEditSection' => $service->canRoute($userId, ['action' => 'edit'], $request),
            'canEditContent' => $service->can($userId, 'admin.cakestart.sections.editcontent'),
            'canEditSeo' => $service->can($userId, 'admin.cakestart.sections.editseo'),
        ];
    }

    private function editableFields(array $permissions, string $tab): array
    {
        if ($tab === 'seo') return $permissions['canEditSeo'] ? self::SEO_FIELDS : [];
        $fields = $permissions['canEditSection'] ? self::SETTINGS_FIELDS : [];
        if ($permissions['canEditContent']) $fields[] = 'content';
        return $fields;
    }

    public function index()
    {
        $table = $this->fetchTable('CakeStart.Sections');
        $workspace = $this->loadComponent('CakeStart.SectionWorkspace');
        $allSections = $workspace->sections();

        $requestedId = $this->request->getQuery('section_id', $this->request->getQuery('selected'));
        $selectedId = filter_var($requestedId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
        $tab = $this->request->getQuery('tab', 'settings');
        if (!in_array($tab, ['settings', 'collection', 'cells', 'seo'], true)) $tab = 'settings';

        if (!$selectedId && $allSections) {
            $first = reset($allSections);
            return $this->redirect(['action' => 'index', '?' => ['section_id' => $first->id, 'tab' => $tab]]);
        }

        $selectedSection = $selectedId ? ($allSections[$selectedId] ?? null) : null;
        if ($selectedId && !$selectedSection) {
            throw new \Cake\Http\Exception\NotFoundException(__('Section not found'));
        }

        if ($tab === 'collection') {
            $this->request->allowMethod(['get', 'head']);
            $url = $workspace->collectionUrl($selectedSection);
            if ($url && $workspace->canRoute($url)) return $this->redirect($url);
            if ($selectedSection) return $this->redirect(['action' => 'index', '?' => ['section_id' => $selectedId, 'tab' => 'settings']]);
            $tab = 'settings';
        }
        if ($tab === 'cells' && !$workspace->canRoute(['controller' => 'SectionCells', 'action' => 'index'])) {
            throw new \Cake\Http\Exception\ForbiddenException();
        }

        $parentSections = $selectedSection ? $this->getSectionOptions($selectedId) : [];
        // Exclude descendants of the selected section from the list of allowed parents.
        foreach ($parentSections as $parentCandidateId => $_label) {
            $cursor = (int)$parentCandidateId;
            $seen = [];
            while ($cursor && !isset($seen[$cursor])) {
                if ($cursor === $selectedId) {
                    unset($parentSections[$parentCandidateId]);
                    break;
                }
                $seen[$cursor] = true;
                $cursor = (int)($allSections[$cursor]->parent_id ?? 0);
            }
        }
        $layouts = $this->getLayoutOptions();
        $permissions = $this->editPermissions();

        if ($selectedSection && $this->request->is(['post', 'put', 'patch'])) {
            if (!in_array($tab, ['settings', 'seo'], true)) {
                return $this->redirect(['action' => 'index', '?' => ['section_id' => $selectedId, 'tab' => 'cells']]);
            }

            $fields = $this->editableFields($permissions, $tab);
            if (!$fields) throw new ForbiddenException();

            $selectedSection = $table->patchEntity($selectedSection, array_intersect_key($this->request->getData(), array_flip($fields)), ['fields' => $fields]);

            // Prevent moving a section under itself or one of its descendants.
            if ($tab === 'settings' && $selectedSection->parent_id !== null) {
                $parentId = (int)$selectedSection->parent_id;
                $visited = [];
                while ($parentId && !isset($visited[$parentId])) {
                    if ($parentId === $selectedId) {
                        $selectedSection->setError('parent_id', [__('A section cannot be its own parent')]);
                        break;
                    }
                    $visited[$parentId] = true;
                    $parentId = (int)($allSections[$parentId]->parent_id ?? 0);
                }
            }

            if (!$selectedSection->hasErrors() && $table->save($selectedSection)) {
                $this->Flash->success(__('The section has been saved'));
                return $this->redirect(['action' => 'index', '?' => ['section_id' => $selectedId, 'tab' => $tab]]);
            }
            $this->Flash->error(__('The section could not be saved'));
        }

        $cells = $selectedSection && $tab === 'cells'
            ? $this->fetchTable('CakeStart.SectionCells')->find()
                ->where(['section_id' => $selectedId])
                ->orderBy(['priority' => 'ASC', 'id' => 'ASC'])->all()->toArray()
            : [];

        $this->set($workspace->data($allSections, $selectedSection, $tab) + $permissions + compact('parentSections', 'layouts', 'cells'));
    }

    public function add()
    {
        $sections = $this->fetchTable('CakeStart.Sections');
        $section = $sections->newEmptyEntity();
        $section->is_enabled = true;
        $section->set('is_indexable', true);
        $section->set('is_in_sitemap', true);
        $permissions = $this->editPermissions();

        $layouts = $this->getLayoutOptions();

        // Preselect the parent layout or the default layout for a new section.
        if ($this->request->is('get')) {
            $parentId = filter_var($this->request->getQuery('parent_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($parentId) {
                $parent = $sections->find()->where(['id' => $parentId])->first();
                if ($parent) {
                    $section->parent_id = $parent->id;
                    if (isset($layouts[$parent->layout_id])) {
                        $section->layout_id = $parent->layout_id;
                    }
                }
            }

            if ($section->layout_id === null && $layouts) {
                $default = $this->fetchTable('CakeStart.Layouts')->find()
                    ->where(['template' => 'default', 'id IN' => array_keys($layouts)])
                    ->orderBy(['id' => 'ASC'])
                    ->first();
                $section->layout_id = $default?->id;
            }
        }

        if ($this->request->is('post')) {
            $fields = self::SETTINGS_FIELDS;
            if ($permissions['canEditContent']) $fields[] = 'content';
            if ($permissions['canEditSeo']) $fields = array_merge($fields, self::SEO_FIELDS);
            $section = $sections->patchEntity($section, array_intersect_key($this->request->getData(), array_flip($fields)), ['fields' => $fields]);

            if ($sections->save($section)) {
                $this->Flash->success(__('The section has been added'));
                return $this->Modal->success(['action' => 'index', '?' => ['section_id' => $section->id, 'tab' => 'settings']]);
            }

            $this->Modal->invalid();
        }

        $parentSections = $this->getSectionOptions();
        $this->set($permissions + compact('section', 'layouts', 'parentSections'));
        $this->render('action');
    }

    public function edit(int $id)
    {
        $sections = $this->fetchTable('CakeStart.Sections');
        $section = $sections->get($id);
        $permissions = $this->editPermissions();

        if ($this->request->is(['patch', 'post', 'put'])) {
            $fields = array_merge($this->editableFields($permissions, 'settings'), $this->editableFields($permissions, 'seo'));
            if (!$fields) throw new ForbiddenException();
            $section = $sections->patchEntity($section, array_intersect_key($this->request->getData(), array_flip($fields)), ['fields' => $fields]);

            if ($sections->save($section)) {
                $this->Flash->success(__('The section has been saved'));
                return $this->Modal->success(['action' => 'index']);
            }

            $this->Modal->invalid();
        }

        $layouts = $this->getLayoutOptions();
        $parentSections = $this->getSectionOptions($section->id);
        $this->set($permissions + compact('section', 'layouts', 'parentSections'));
        $this->render('action');
    }

    public function delete(int $id)
    {
        $this->request->allowMethod(['get', 'post']);
        $sections = $this->fetchTable('CakeStart.Sections');
        $section = $sections->get($id);
        if ($section->isSystem()) {
            throw new ForbiddenException();
        }

        if ($this->request->is('post')) {
            try {
                // ORM deletion is atomic and includes dependent associations.
                if ($sections->delete($section)) {
                    $this->Flash->success(__('The section has been deleted'));
                    return $this->Modal->success(['action' => 'index']);
                }
            } catch (\Exception $exception) {
                Log::error($exception->getMessage());
            }

            $this->Flash->error(__('The section could not be deleted'));
            return $this->Modal->success(['action' => 'index']);
        }

        $this->set('message', __('Delete this section, all child sections, cells and collection records? This cannot be undone.'));
        $this->render('/element/action/delete');
    }

    public function toggle(int $id)
    {
        $this->request->allowMethod(['post']);

        $sections = $this->fetchTable('CakeStart.Sections');
        $section = $sections->get($id);
        if ($section->isSystem()) {
            throw new ForbiddenException();
        }

        $section->set('is_enabled', !$section->is_enabled);
        if (!$sections->save($section)) {
            return $this->response->withStatus(422);
        }

        return $this->response->withStatus(204);
    }

    public function priority()
    {
        $this->request->allowMethod(['post']);

        if (!$this->Action->priority('CakeStart.Sections')) {
            return $this->response->withStatus(422);
        }

        return $this->response->withStatus(204);
    }

    /** Save a complete nested order. Existing flat priority endpoint stays unchanged. */
    public function treePriority()
    {
        $this->request->allowMethod(['post']);
        $raw = $this->request->getData('tree');
        $rows = is_string($raw) ? json_decode($raw, true) : null;
        if (!is_array($rows) || !$rows) return $this->response->withStatus(422);

        $entries = [];
        $byParent = [];
        foreach ($rows as $row) {
            if (!is_array($row) || !isset($row['id'], $row['priority']) || !is_int($row['id']) || $row['id'] < 1 ||
                !is_int($row['priority']) || $row['priority'] < 0 ||
                !array_key_exists('parent_id', $row) || ($row['parent_id'] !== null && (!is_int($row['parent_id']) || $row['parent_id'] < 1)) ||
                isset($entries[$row['id']])) return $this->response->withStatus(422);
            $id = $row['id'];
            $entries[$id] = $row;
            $byParent[$row['parent_id'] ?? 0][] = $row['priority'];
        }
        foreach ($byParent as $positions) {
            sort($positions, SORT_NUMERIC);
            if ($positions !== range(0, count($positions) - 1)) return $this->response->withStatus(422);
        }
        foreach ($entries as $id => $row) {
            $parentId = $row['parent_id'];
            $seen = [$id => true];
            while ($parentId !== null) {
                if (!isset($entries[$parentId]) || isset($seen[$parentId])) return $this->response->withStatus(422);
                $seen[$parentId] = true;
                $parentId = $entries[$parentId]['parent_id'];
            }
        }

        $table = $this->fetchTable('CakeStart.Sections');
        try {
            $table->getConnection()->transactional(function () use ($table, $entries): void {
                $existing = $table->find()->all()->indexBy('id')->toArray();
                if (count($existing) !== count($entries) || array_diff_key($existing, $entries)) {
                    throw new \RuntimeException('Section tree changed');
                }
                foreach ($entries as $id => $entry) {
                    $section = $existing[$id];
                    if ((int)$section->priority === $entry['priority'] && ($section->parent_id === null ? null : (int)$section->parent_id) === $entry['parent_id']) continue;
                    $section->set('parent_id', $entry['parent_id']);
                    $section->set('priority', $entry['priority']);
                    if (!$table->save($section)) throw new \RuntimeException('Could not save section order');
                }
            });
        } catch (\Throwable $e) {
            return $this->response->withStatus(422);
        }
        return $this->response->withStatus(204);
    }

    private function getLayoutOptions(): array
    {
        $items = $this->fetchTable('CakeStart.Layouts')->find()
            ->where(['is_enabled' => true])
            ->orderBy(['id' => 'ASC'])
            ->all()
            ->toArray();

        return $this->treeOptions($items);
    }

    private function getSectionOptions(?int $excludeId = null): array
    {
        $query = $this->fetchTable('CakeStart.Sections')->find()->orderBy(['priority' => 'ASC', 'id' => 'ASC']);
        if ($excludeId) $query->where(['id !=' => $excludeId]);
        return $this->treeOptions($query->all()->toArray());
    }

    private function treeOptions(array $items): array
    {
        $result = [];

        $walk = function (?int $parentId = null, int $level = 0) use (&$walk, &$result, $items) {
            foreach ($items as $item) {
                if ($item->parent_id !== $parentId) continue;
                $result[$item->id] = str_repeat('— ', $level) . $item->name;
                $walk($item->id, $level + 1);
            }
        };

        $walk();
        return $result;
    }
}
