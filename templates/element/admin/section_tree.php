<?php
$sectionRoute = ['plugin' => 'CakeStart', 'prefix' => 'Admin', 'controller' => 'Sections'];
$canSortSections = $this->Permission->canRoute($sectionRoute + ['action' => 'treePriority']);
?>
<ul data-cs-tree-list class="list-unstyled mb-0<?= $parentId !== 0 ? ' ps-3 mt-1' : '' ?>" <?= $parentId !== 0 ? 'data-cs-sort-children' : '' ?>>
    <?php foreach ($treeChildren[$parentId] ?? [] as $node) { ?>
        <?php
        $id = (int)$node->id;
        $nodeHasChildren = isset($hasChildren[$id]);
        $expanded = isset($expandedIds[$id]);
        $loaded = !$nodeHasChildren || $expanded;
        $treeUrl = $this->Url->build($sectionRoute + ['action' => 'index', '?' => ['tree_parent' => $id, 'section_id' => $selectedId, 'tab' => str_starts_with($tab, 'collection:') ? 'collection' : $tab]]);
        $active = $selectedId === $id;
        $url = $this->Url->build($sectionRoute + ['action' => 'index', '?' => ['section_id' => $id, 'tab' => str_starts_with($tab, 'collection:') ? 'collection' : $tab]]);
        ?>
        <li class="cs-tree-item mb-1" data-id="<?= $id ?>"<?= $node->isSystem() ? ' data-cs-root-only' : '' ?>>
            <div class="cs-tree-row d-flex align-items-center gap-1<?= $active ? ' cs-tree-row--active' : '' ?>">
                <?php if ($canSortSections) { ?>
                    <span class="cs-tree-grip" data-cs-sort-handle draggable="true"
                          title="<?= h(__('Drag to change position or parent')) ?>"
                          aria-label="<?= h(__('Drag section')) ?>"><?= $this->Icon->svg('move') ?></span>
                <?php } ?>
                <button type="button" class="btn btn-sm cs-tree-toggle<?= !$nodeHasChildren ? ' invisible' : '' ?>"
                        data-cs-tree-toggle data-url="<?= h($treeUrl) ?>"
                        aria-expanded="<?= $nodeHasChildren && $expanded ? 'true' : 'false' ?>"
                        aria-controls="cs-tree-<?= $id ?>" aria-label="<?= h(__('Toggle subsections')) ?>"></button>
                <a href="<?= $url ?>"
                   class="cs-tree-link d-flex align-items-center justify-content-between gap-2 flex-grow-1 text-decoration-none text-body<?= !$node->is_enabled ? ' opacity-50' : '' ?>"
                    <?= $active ? 'aria-current="page"' : '' ?> title="<?= h($node->name) ?>">
                    <span class="text-truncate"><span class="small text-muted me-1" title="<?= h(__('Section ID')) ?>"><?= $id ?></span><?= h($node->name) ?></span>
                    <?php if (isset($collectionCounts[$id]) || !empty($cellCounts[$id])) { ?>
                        <span class="small ms-2 flex-shrink-0<?= isset($inactiveCollections[$id]) ? ' text-warning' : ' opacity-75' ?>" title="<?= h(__('Collection records / Cells')) ?>"><?= $collectionCounts[$id] ?? '—' ?> / <?= $canViewCells ? (int)($cellCounts[$id] ?? 0) : '—' ?></span>
                    <?php } ?>
                </a>
            </div>
            <div class="cs-tree-branch collapse<?= $nodeHasChildren && $expanded ? ' show' : '' ?>" id="cs-tree-<?= $id ?>" data-loaded="<?= $loaded ? '1' : '0' ?>">
                <?php if ($loaded): ?>
                    <?= $this->element('CakeStart.admin/section_tree', ['parentId' => $id]) ?>
                <?php endif; ?>
            </div>
        </li>
    <?php } ?>
</ul>
