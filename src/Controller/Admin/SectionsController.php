<?php
declare(strict_types=1);

namespace CakeStart\Controller\Admin;

use Cake\Core\Configure;
use Cake\Http\Exception\ForbiddenException;
use Cake\Log\Log;
use Cake\ORM\Exception\PersistenceFailedException;
use CakeStart\Service\LocalizationService;
use CakeStart\Service\Permission\PermissionService;
use CakeStart\Service\SectionCopyService;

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

    private function settingsFields(): array
    {
        $fields = self::SETTINGS_FIELDS;
        if (Configure::read('CakeStart.Localization.enabled', false)) {
            $fields = array_merge($fields, ['locale', 'page_type', 'translation_parent_id']);
        }
        return $fields;
    }

    private function editableFields(array $permissions, string $tab): array
    {
        if ($tab === 'seo') return $permissions['canEditSeo'] ? self::SEO_FIELDS : [];
        $fields = $permissions['canEditSection'] ? $this->settingsFields() : [];
        if ($permissions['canEditContent']) $fields[] = 'content';
        return $fields;
    }

    public function index()
    {
        $table = $this->fetchTable('CakeStart.Sections');
        $workspace = $this->loadComponent('CakeStart.SectionWorkspace');

        $requestedId = $this->request->getQuery('section_id', $this->request->getQuery('selected'));
        $selectedId = filter_var($requestedId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
        $tab = $this->request->getQuery('tab', 'settings');
        if (!in_array($tab, ['settings', 'collection', 'cells', 'seo'], true)) $tab = 'settings';

        if ($this->request->getQuery('tree_parent') !== null) {
            $this->request->allowMethod(['get', 'head']);
            $parentId = filter_var($this->request->getQuery('tree_parent'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if (!$parentId || !$table->exists(['id' => $parentId])) {
                throw new \Cake\Http\Exception\NotFoundException(__('Section not found'));
            }
            $selectedSection = $selectedId ? $table->find()->select(['id'])->where(['id' => $selectedId])->first() : null;
            $this->set($workspace->treeData($selectedSection, $tab, $parentId) + compact('parentId'));
            $this->viewBuilder()->disableAutoLayout();
            return $this->render('/element/admin/section_tree');
        }

        if ($this->request->getQuery('parent_options') === '1') {
            $this->request->allowMethod(['get', 'head']);
            if (!$this->editPermissions()['canEditSection']) {
                throw new ForbiddenException();
            }
            if ($selectedId && !$table->exists(['id' => $selectedId])) {
                throw new \Cake\Http\Exception\NotFoundException(__('Section not found'));
            }
            $options = [];
            foreach ($this->getSectionOptions($selectedId) as $id => $label) {
                $options[] = ['id' => $id, 'label' => $label];
            }
            return $this->response->withType('application/json')->withStringBody(
                json_encode($options, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)
            );
        }

        if (!$selectedId) {
            $first = $table->find()->select(['id'])->where(['parent_id IS' => null])
                ->orderBy(['priority' => 'ASC', 'id' => 'ASC'])->first();
            if ($first) {
                return $this->redirect(['action' => 'index', '?' => ['section_id' => $first->id, 'tab' => $tab]]);
            }
        }

        $selectedSection = $selectedId ? $table->find()->where(['id' => $selectedId])->first() : null;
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

        $layouts = $this->getLayoutOptions();
        $permissions = $this->editPermissions();

        if ($selectedSection && $this->request->is(['post', 'put', 'patch'])) {
            if (!in_array($tab, ['settings', 'seo'], true)) {
                return $this->redirect(['action' => 'index', '?' => ['section_id' => $selectedId, 'tab' => 'cells']]);
            }

            $fields = $this->editableFields($permissions, $tab);
            if (!$fields) throw new ForbiddenException();

            $selectedSection = $table->patchEntity($selectedSection, array_intersect_key($this->request->getData(), array_flip($fields)), ['fields' => $fields]);

            // SectionsTable validates the complete parent chain on save.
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

        $parentSections = [];
        if ($selectedSection && $selectedSection->parent_id !== null) {
            $parent = $table->find()->select(['id', 'name'])->where(['id' => $selectedSection->parent_id])->first();
            if ($parent) {
                $parentSections[$parent->id] = $parent->name;
            }
        }
        $effectiveLocale = null;
        if ($selectedSection && $tab === 'settings' && !$selectedSection->hasErrors()
            && Configure::read('CakeStart.Localization.enabled', false)) {
            $effectiveLocale = (new LocalizationService($table))->localeFor($selectedSection);
        }
        $this->set($workspace->treeData($selectedSection, $tab) + $permissions + compact('parentSections', 'layouts', 'cells', 'effectiveLocale'));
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
            $fields = $this->settingsFields();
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

    public function copy(int $id)
    {
        $this->request->allowMethod(['get', 'head', 'post']);
        $permissions = $this->editPermissions();
        $workspace = $this->SectionWorkspace;
        if (!$workspace->canRoute(['action' => 'add']) || !$permissions['canEditContent']
            || !$permissions['canEditSeo'] || !$workspace->canRoute(['controller' => 'SectionCells', 'action' => 'add'])) {
            throw new ForbiddenException();
        }

        $sections = $this->fetchTable('CakeStart.Sections');
        $source = $sections->get($id);
        $parentId = $source->parent_id;
        $name = mb_substr($source->name, 0, 248) . ' (copy)';
        $slug = substr($source->slug, 0, 250) . '-copy';
        $includeChildren = false;
        $translationLocale = '';
        $translationLocales = [];
        if (Configure::read('CakeStart.Localization.enabled', false)) {
            $translationLocales = (array)Configure::read('CakeStart.Localization.locales', []);
            $defaultLocale = (string)Configure::read('CakeStart.Localization.defaultLocale', 'en');
            $translationLocales[$defaultLocale] ??= $defaultLocale;
            $sourceLocale = (new LocalizationService($sections))->localeFor($source);
            unset($translationLocales[$sourceLocale]);
        }
        $error = null;

        if ($this->request->is('post')) {
            $data = $this->request->getData();
            $parent = $data['parent_id'] ?? '';
            $parentId = $parent === '' || $parent === null ? null : (
                (is_int($parent) || is_string($parent))
                    ? filter_var($parent, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
                    : false
            );
            $name = is_string($data['name'] ?? null) ? trim($data['name']) : '';
            $slug = is_string($data['slug'] ?? null) ? trim($data['slug']) : '';
            $includeChildren = in_array($data['include_children'] ?? null, [1, '1'], true);
            $translationLocale = $data['translation_locale'] ?? '';
            if (!is_string($translationLocale) || ($translationLocale !== '' && !array_key_exists($translationLocale, $translationLocales))) {
                $translationLocale = '';
                $error = __('Select a configured translation language.');
            }

            if ($error === null && ($parentId === false || $name === '' || mb_strlen($name) > 255
                || strlen($slug) > 255 || !preg_match('/^[a-z0-9-]+$/D', $slug))) {
                $error = __('Select a valid parent, name and slug.');
            }
            if ($error === null) {
                try {
                    $service = new SectionCopyService($sections, $this->fetchTable('CakeStart.SectionCells'));
                    $copy = $service->copy($id, $parentId, $name, $slug, $includeChildren, $translationLocale ?: null);
                } catch (\DomainException $exception) {
                    $error = $exception->getMessage();
                } catch (PersistenceFailedException $exception) {
                    Log::warning('Section copy failed validation for source ' . $id);
                    $error = __('The copy could not be saved. Check the URL and source section settings.');
                } catch (\Throwable $exception) {
                    Log::error($exception->getMessage());
                    $error = __('Could not confirm the section copy. Check the tree before trying again.');
                }
                if ($error === null) {
                    $this->Flash->success(__('The section has been copied'));

                    return $this->Modal->success(['action' => 'index', '?' => ['section_id' => $copy->id, 'tab' => 'settings']]);
                }
            }
            $this->Modal->invalid();
        }

        $parentSections = $this->getSectionOptions($id);
        $this->set(compact('source', 'parentId', 'parentSections', 'name', 'slug', 'includeChildren', 'translationLocale', 'translationLocales', 'error'));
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
        if ($this->request->getData('tree_move') !== null) {
            return $this->saveTreeMove();
        }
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

    /** Persist only the two complete sibling lists affected by a drag operation. */
    private function saveTreeMove(): \Cake\Http\Response
    {
        $raw = $this->request->getData('tree_move');
        $move = is_string($raw) ? json_decode($raw, true) : null;
        if (!is_array($move) || !isset($move['id'], $move['from_order'], $move['to_order'])
            || !is_int($move['id']) || $move['id'] < 1
            || !array_key_exists('from_parent_id', $move) || !array_key_exists('to_parent_id', $move)) {
            return $this->response->withStatus(422);
        }
        $id = $move['id'];
        $from = $move['from_parent_id'];
        $to = $move['to_parent_id'];
        foreach ([$from, $to] as $parent) {
            if ($parent !== null && (!is_int($parent) || $parent < 1)) {
                return $this->response->withStatus(422);
            }
        }
        foreach ([$move['from_order'], $move['to_order']] as $order) {
            if (!is_array($order) || !array_is_list($order)) {
                return $this->response->withStatus(422);
            }
            foreach ($order as $itemId) {
                if (!is_int($itemId) || $itemId < 1) {
                    return $this->response->withStatus(422);
                }
            }
            if (count($order) !== count(array_unique($order))) {
                return $this->response->withStatus(422);
            }
        }
        $fromOrder = $move['from_order'];
        $toOrder = $move['to_order'];
        if (!in_array($id, $toOrder, true) || ($from === $to && $fromOrder !== $toOrder)
            || ($from !== $to && array_intersect($fromOrder, $toOrder))) {
            return $this->response->withStatus(422);
        }

        $table = $this->fetchTable('CakeStart.Sections');
        try {
            $table->getConnection()->transactional(function () use ($table, $id, $from, $to, $fromOrder, $toOrder): void {
                $siblings = static function (?int $parentId) use ($table): array {
                    return $table->find()->where($parentId === null ? ['parent_id IS' => null] : ['parent_id' => $parentId])
                        ->all()->indexBy('id')->toArray();
                };
                $source = $siblings($from);
                $destination = $from === $to ? $source : $siblings($to);
                if (!isset($source[$id])) {
                    throw new \RuntimeException('Section tree changed');
                }
                $expectedSource = $from === $to ? $fromOrder : [...$fromOrder, $id];
                $expectedDestination = $from === $to ? $toOrder : array_values(array_filter($toOrder, static fn(int $value): bool => $value !== $id));
                $matches = static fn(array $items, array $expected): bool => count($items) === count($expected) && !array_diff(array_keys($items), $expected);
                if (!$matches($source, $expectedSource) || !$matches($destination, $expectedDestination)) {
                    throw new \RuntimeException('Section tree changed');
                }

                $section = $source[$id];
                $section->set('parent_id', $to);
                $section->set('priority', array_search($id, $toOrder, true));
                // ORM rules reject missing parents, cycles, duplicate URLs and system moves.
                $table->saveOrFail($section);
                $groups = $from === $to ? [[$destination, $toOrder]] : [[$source, $fromOrder], [$destination, $toOrder]];
                foreach ($groups as [$items, $order]) {
                    foreach ($order as $priority => $itemId) {
                        if ($itemId === $id || (int)$items[$itemId]->priority === $priority) {
                            continue;
                        }
                        $items[$itemId]->set('priority', $priority);
                        $table->saveOrFail($items[$itemId]);
                    }
                }
            });
        } catch (PersistenceFailedException $exception) {
            $errors = $exception->getEntity()->getErrors();
            $message = match (true) {
                !empty($errors['slug']) => __('A section with this URL already exists in the destination.'),
                !empty($errors['parent_id']) => __('The selected parent section is not allowed.'),
                default => __('Could not save section order'),
            };
            return $this->response->withStatus(422)->withType('application/json')->withStringBody(
                json_encode(['message' => $message], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)
            );
        } catch (\Throwable $exception) {
            Log::error($exception->getMessage());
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
        $query = $this->fetchTable('CakeStart.Sections')->find()->select(['id', 'parent_id', 'name'])->orderBy(['priority' => 'ASC', 'id' => 'ASC']);
        if ($excludeId) $query->where(['id !=' => $excludeId]);
        return $this->treeOptions($query->all()->toArray());
    }

    private function treeOptions(array $items): array
    {
        $result = [];

        $children = [];
        foreach ($items as $item) {
            $children[$item->parent_id ?? 0][] = $item;
        }
        $walk = function (?int $parentId = null, int $level = 0) use (&$walk, &$result, $children) {
            foreach ($children[$parentId ?? 0] ?? [] as $item) {
                if (isset($result[$item->id])) {
                    continue;
                }
                $result[$item->id] = str_repeat('— ', $level) . $item->name;
                $walk($item->id, $level + 1);
            }
        };

        $walk();
        return $result;
    }
}
