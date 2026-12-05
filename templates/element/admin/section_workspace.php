<?php
$this->assign('title', __('Sections'));
$sectionRoute = ['plugin' => 'CakeStart', 'prefix' => 'Admin', 'controller' => 'Sections'];
$canAddSection = $this->Permission->canRoute($sectionRoute + ['action' => 'add']);
$canSortSections = $this->Permission->canRoute($sectionRoute + ['action' => 'treePriority']);

$renderTree = function (int $parentId = 0, int $level = 0) use (&$renderTree, $treeChildren, $expandedIds, $selectedId, $tab, $cellCounts, $collectionCounts, $inactiveCollections, $canViewCells, $sectionRoute, $canSortSections) {
    ?>
    <ul class="list-unstyled mb-0<?= $level > 0 ? ' ps-3 mt-1' : '' ?>" <?= $level > 0 ? 'data-cs-sort-children' : '' ?>>
        <?php foreach ($treeChildren[$parentId] ?? [] as $node) { ?>
            <?php
            $id = (int)$node->id;
            $hasChildren = !empty($treeChildren[$id]);
            $expanded = $level === 0 || isset($expandedIds[$id]);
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
                    <button type="button" class="btn btn-sm cs-tree-toggle<?= !$hasChildren ? ' invisible' : '' ?>"
                            data-bs-toggle="collapse" data-bs-target="#cs-tree-<?= $id ?>"
                            aria-expanded="<?= $hasChildren && $expanded ? 'true' : 'false' ?>"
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
                <div class="cs-tree-branch collapse<?= $hasChildren && $expanded ? ' show' : '' ?>" id="cs-tree-<?= $id ?>">
                    <?php $renderTree($id, $level + 1); ?>
                </div>
            </li>
        <?php } ?>
    </ul>
    <?php
};
?>


<div class="border-bottom pb-3 mb-4">
    <h1 class="mb-0"><?= __('Sections') ?></h1>
</div>

<div id="cs-sections-workspace" class="row g-0">
    <aside class="col-12 col-lg-3 cs-sections-sidebar pe-lg-3 pb-3 pb-lg-0" aria-label="<?= h(__('Section tree')) ?>">
        <div class="p-0">
            <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
                <h2 class="fs-6 fw-semibold mb-0"><?= __('Site structure') ?></h2>
                <?php if ($canAddSection) { ?>
                    <a href="<?= $this->Url->build($sectionRoute + ['action' => 'add']) ?>" data-cs-modal
                       class="btn btn-link text-primary btn-sm p-1 text-decoration-none" title="<?= h(__('Add root section')) ?>"
                       aria-label="<?= h(__('Add root section')) ?>"><?= $this->Icon->svg('plus') ?></a>
                <?php } ?>
            </div>
            <?php if ($treeChildren) { ?>
                <div<?= $canSortSections ? ' data-cs-sortable="tree" data-action="' . h($this->Url->build($sectionRoute + ['action' => 'treePriority'])) . '" data-error="' . h(__('Could not save section order')) . '"' : '' ?>>
                    <?php $renderTree(); ?>
                </div>
            <?php } else { ?>
                <p class="text-muted mb-0"><?= __('No sections') ?></p>
            <?php } ?>
        </div>
    </aside>

    <section class="col-12 col-lg-9 min-w-0 ps-lg-4 pt-3 pt-lg-0">
        <?php if (!$selectedSection) { ?>
            <div class="border rounded p-4 text-muted"><?= __('Select a section in the tree') ?></div>
        <?php } else { ?>
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-3">
                <div>
                    <h2 class="h3 mb-1"><?= h($selectedSection->name) ?></h2>
                    <div class="small text-muted">
                        ID <?= (int)$selectedSection->id ?> ·
                        <a href="<?= h($selectedSection->public_url) ?>" target="_blank" rel="noopener noreferrer"
                           class="text-muted text-decoration-none" title="<?= h(__('Open on site')) ?>">
                            <span class="text-decoration-underline"><?= h($selectedSection->public_url) ?></span>
                        </a>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <?php
                    $canToggleSection = !$selectedSection->isSystem() && $this->Permission->canRoute($sectionRoute + ['action' => 'toggle']);
                    $canDeleteSection = !$selectedSection->isSystem() && $this->Permission->canRoute($sectionRoute + ['action' => 'delete']);
                    ?>
                    <?php if ($canToggleSection || $canDeleteSection) { ?>
                        <div class="btn-group" role="group" aria-label="<?= h(__('Section actions')) ?>">
                            <?php if ($canToggleSection) { ?>
                                <div class="h5">
                                    <?= $this->element('CakeStart.btn/switch', ['id' => $selectedId, 'is_enabled' => $selectedSection->is_enabled, 'url' => $sectionRoute + ['action' => 'toggle']]) ?>
                                </div>
                            <?php } ?>
                            <?php if ($canDeleteSection) { ?>
                                <?= $this->element('CakeStart.btn/delete', ['url' => $sectionRoute + ['action' => 'delete', $selectedId]]) ?>
                            <?php } ?>
                        </div>
                    <?php } ?>
                    <?php if ($canAddSection) { ?>
                        <a href="<?= $this->Url->build($sectionRoute + ['action' => 'add', '?' => ['parent_id' => $selectedId]]) ?>" data-cs-modal
                           class="btn btn-outline-primary" title="<?= h(__('Add subsection')) ?>"
                           aria-label="<?= h(__('Add subsection')) ?>"><?= $this->Icon->svg('plus') ?></a>
                    <?php } ?>
                </div>
            </div>
            <hr class="mt-0 mb-3">

            <ul class="nav nav-tabs mb-4" aria-label="<?= h(__('Section options')) ?>">
                <?php
                $tabs = ['settings' => ['label' => __('Settings')]];
                foreach ($collectionTabs as $name => $collection) {
                    $label = $name . ($collection['count'] !== null ? ' (' . $collection['count'] . ')' : '');
                    $tabs['collection:' . $name] = ['label' => $label, 'url' => $collection['url'], 'inactive' => !$collection['active']];
                }
                if ($canViewCells) {
                    $tabs['cells'] = ['label' => __('Cells') . ' (' . (int)($cellCounts[$selectedId] ?? 0) . ')'];
                }
                $tabs['seo'] = ['label' => __('SEO')];
                ?>
                <?php foreach ($tabs as $key => $item) { ?>
                    <li class="nav-item">
                        <a class="nav-link<?= $tab === $key ? ' active' : '' ?><?= !empty($item['inactive']) ? ' text-warning' : '' ?>"
                           href="<?= $this->Url->build($item['url'] ?? ($sectionRoute + ['action' => 'index', '?' => ['section_id' => $selectedId, 'tab' => $key]])) ?>"
                            <?= $tab === $key ? 'aria-current="page"' : '' ?>><?= h($item['label']) ?><?= !empty($item['inactive']) ? ' ⚠' : '' ?></a>
                    </li>
                <?php } ?>
            </ul>

            <?php if (!empty($tabs[$tab]['inactive'])) { ?>
                <div class="alert alert-warning" role="alert">
                    <strong><?= __('Inactive collection') ?></strong> — <?= __('These records are not published through this section. Move them to a compatible section or delete them.') ?>
                </div>
            <?php } ?>

            <?= $workspaceContent ?>
        <?php } ?>
    </section>
</div>
