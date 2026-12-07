<?php
declare(strict_types=1);

namespace CakeStart\Controller\Component;

use Cake\Controller\Component;
use CakeStart\Service\Permission\PermissionService;

class SectionWorkspaceComponent extends Component
{
    private ?PermissionService $permission = null;

    /** Prepare the section tree and tabs for a collection list. */
    public function prepare(object $section): void
    {
        $controller = $this->getController();
        $controller->set($this->treeData($section, 'collection:' . $controller->getRequest()->getParam('controller')));
        $controller->set('collectionWorkspace', true);
    }

    public function sections(): array
    {
        return $this->getController()->fetchTable('CakeStart.Sections')->find()
            ->orderBy(['priority' => 'ASC', 'id' => 'ASC'])->all()->indexBy('id')->toArray();
    }

    public function canRoute(array $url): bool
    {
        $request = $this->getController()->getRequest();
        $identity = $request->getAttribute('identity');
        return $identity && ($this->permission ??= new PermissionService())->canRoute((int)$identity->getIdentifier(), $url, $request);
    }

    public function collectionUrl(?object $section, ?string $controller = null): ?array
    {
        if (!$section) {
            return null;
        }
        if ($controller === null && !$this->getController()->fetchTable('CakeStart.Sections')->collectionClass($section)) {
            return null;
        }
        $controller ??= $section->controller;
        if (!$controller) {
            return null;
        }

        return ['plugin' => null, 'prefix' => 'Admin', 'controller' => $controller, 'action' => 'index',
            '?' => ['section_id' => (int)$section->id, 'from' => 'sections']];
    }

    private function collectionData(array $allSections): array
    {
        if (!$allSections) {
            return [[], [], []];
        }
        $controller = $this->getController();
        $sections = $controller->fetchTable('CakeStart.Sections');
        $classes = $sections->collectionClasses();
        $active = [];
        foreach ($allSections as $section) {
            $class = $sections->collectionClass($section);
            if ($class) {
                $active[(int)$section->id] = $section->controller;
                $classes[$section->controller] = $class;
            }
        }

        $tabs = [];
        $totals = [];
        $inactive = [];
        $countsByTable = [];
        foreach ($classes as $name => $class) {
            if (!$this->canRoute(['plugin' => null, 'prefix' => 'Admin', 'controller' => $name, 'action' => 'index'])) {
                continue;
            }
            $alias = $class::COLLECTION_TABLE;
            $counts = [];
            if ($alias) {
                if (!isset($countsByTable[$alias])) {
                    $query = $controller->fetchTable($alias)->find();
                    $query->select(['section_id', 'total' => $query->func()->count('*')])
                        ->where(['section_id IN' => array_keys($allSections)])
                        ->groupBy(['section_id'])->disableHydration();
                    $countsByTable[$alias] = [];
                    foreach ($query->all() as $row) {
                        $countsByTable[$alias][(int)$row['section_id']] = (int)$row['total'];
                    }
                }
                $counts = $countsByTable[$alias];
            }

            foreach ($allSections as $id => $section) {
                $isActive = ($active[$id] ?? null) === $name;
                $count = $counts[$id] ?? 0;
                if (!$isActive && !$count) {
                    continue;
                }
                // Prefer the active controller if several controllers share a table alias.
                if (!$isActive && isset($active[$id]) && $alias && $classes[$active[$id]]::COLLECTION_TABLE === $alias) {
                    continue;
                }
                $tabs[$id][$name] = ['url' => $this->collectionUrl($section, $name), 'count' => $alias ? $count : null, 'active' => $isActive];
                if ($alias && !isset($totals[$id][$alias])) {
                    $totals[$id][$alias] = $count;
                }
                if (!$isActive) {
                    $inactive[$id] = true;
                }
            }
        }
        foreach ($totals as $id => $counts) {
            $totals[$id] = array_sum($counts);
        }
        foreach ($tabs as &$items) {
            uasort($items, static fn(array $a, array $b): int => $b['active'] <=> $a['active']);
        }
        unset($items);

        return [$tabs, $totals, $inactive];
    }

    /** Load roots, the selected section's path and its children, or one requested branch. */
    public function treeData(?object $selectedSection, string $tab, ?int $branchId = null): array
    {
        $table = $this->getController()->fetchTable('CakeStart.Sections');
        $selectedId = $selectedSection ? (int)$selectedSection->id : null;
        $canViewCells = $this->canRoute(['plugin' => 'CakeStart', 'prefix' => 'Admin', 'controller' => 'SectionCells', 'action' => 'index']);
        $expandedIds = [];
        $parts = [];

        if ($branchId === null && $selectedSection) {
            $expandedIds[$selectedId] = true;
            $current = $table->find()->select(['id', 'parent_id', 'slug'])->where(['id' => $selectedId])->first();
            $seen = [];
            while ($current && !isset($seen[$current->id])) {
                $seen[(int)$current->id] = true;
                array_unshift($parts, $current->slug);
                if ($current->parent_id === null) {
                    break;
                }
                $expandedIds[(int)$current->parent_id] = true;
                $current = $table->find()->select(['id', 'parent_id', 'slug'])
                    ->where(['id' => $current->parent_id])->first();
            }
            $selectedSection->public_url = $parts === ['home'] ? '/' : '/' . implode('/', $parts) . '/';
        }

        $query = $table->find()->select(['id', 'parent_id', 'name', 'slug', 'controller', 'prefix', 'priority', 'is_enabled'])
            ->orderBy(['priority' => 'ASC', 'id' => 'ASC']);
        if ($branchId !== null) {
            $query->where(['parent_id' => $branchId]);
        } elseif ($expandedIds) {
            $query->where(['OR' => ['parent_id IS' => null, 'parent_id IN' => array_keys($expandedIds)]]);
        } else {
            $query->where(['parent_id IS' => null]);
        }
        $visible = $query->all()->indexBy('id')->toArray();
        $treeChildren = [];
        foreach ($visible as $item) {
            $treeChildren[$item->parent_id ?? 0][] = $item;
        }

        $hasChildren = [];
        $cellCounts = [];
        if ($visible) {
            $ids = array_keys($visible);
            $childrenQuery = $table->find()->select(['parent_id'])
                ->where(['parent_id IN' => $ids])->distinct(['parent_id'])->disableHydration();
            foreach ($childrenQuery->all() as $row) {
                $hasChildren[(int)$row['parent_id']] = true;
            }
            if ($canViewCells) {
                $countQuery = $this->getController()->fetchTable('CakeStart.SectionCells')->find();
                $countQuery->select(['section_id', 'cell_count' => $countQuery->func()->count('*')])
                    ->where(['section_id IN' => $ids])->groupBy(['section_id']);
                foreach ($countQuery->all() as $row) {
                    $cellCounts[(int)$row->section_id] = (int)$row->cell_count;
                }
            }
        }

        [$allCollectionTabs, $collectionCounts, $inactiveCollections] = $this->collectionData($visible);
        $collectionTabs = $allCollectionTabs[$selectedId] ?? [];

        return compact('treeChildren', 'hasChildren', 'selectedSection', 'expandedIds', 'selectedId', 'tab', 'cellCounts', 'collectionCounts', 'collectionTabs', 'inactiveCollections', 'canViewCells');
    }
}
