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
        $controller->set($this->data($this->sections(), $section, 'collection:' . $controller->getRequest()->getParam('controller')));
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

    public function data(array $allSections, ?object $selectedSection, string $tab): array
    {
        $selectedId = $selectedSection ? (int)$selectedSection->id : null;
        $canViewCells = $this->canRoute(['plugin' => 'CakeStart', 'prefix' => 'Admin', 'controller' => 'SectionCells', 'action' => 'index']);
        $treeChildren = [];
        foreach ($allSections as $item) {
            $parentId = $item->parent_id !== null && isset($allSections[$item->parent_id]) ? (int)$item->parent_id : 0;
            $treeChildren[$parentId][] = $item;

            $parts = [];
            $current = $item;
            $visited = [];
            while ($current && !isset($visited[$current->id])) {
                $visited[$current->id] = true;
                array_unshift($parts, $current->slug);
                $current = $current->parent_id ? ($allSections[$current->parent_id] ?? null) : null;
            }
            $item->public_url = $item->parent_id === null && $item->slug === 'home' ? '/' : '/' . implode('/', $parts) . '/';
        }

        if ($selectedId !== null && isset($allSections[$selectedId])) $selectedSection = $allSections[$selectedId];

        $expandedIds = [];
        $current = $selectedSection;
        while ($current && !isset($expandedIds[$current->id])) {
            $expandedIds[(int)$current->id] = true;
            $current = $current->parent_id !== null ? ($allSections[$current->parent_id] ?? null) : null;
        }

        // Count cells for all sections in one query.
        $cellCounts = [];
        if ($canViewCells) {
            $countQuery = $this->getController()->fetchTable('CakeStart.SectionCells')->find();
            $countQuery->select(['section_id', 'cell_count' => $countQuery->func()->count('*')])->groupBy(['section_id']);
            foreach ($countQuery->all() as $row) $cellCounts[(int)$row->section_id] = (int)$row->cell_count;
        }

        [$allCollectionTabs, $collectionCounts, $inactiveCollections] = $this->collectionData($allSections);
        $collectionTabs = $allCollectionTabs[$selectedId] ?? [];

        return compact('treeChildren', 'selectedSection', 'expandedIds', 'selectedId', 'tab', 'cellCounts', 'collectionCounts', 'collectionTabs', 'inactiveCollections', 'canViewCells');
    }
}
