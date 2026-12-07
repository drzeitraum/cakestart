<?php $this->start('sectionContent'); ?>
<?php if ($selectedSection) { ?>
    <?php if ($tab === 'settings') { ?>
        <?= $this->Form->create($selectedSection, ['url' => ['action' => 'index', '?' => ['section_id' => $selectedId, 'tab' => 'settings']]]) ?>
        <fieldset class="cs-section-fields"<?= $canEditSection ? '' : ' disabled' ?>>
            <div class="row g-3">
                <div class="col-12"><?= $this->Form->control('parent_id', ['disabled' => $selectedSection->isSystem(), 'label' => __('Parent section'), 'options' => $parentSections, 'data-cs-parent-options' => $this->Url->build(['action' => 'index', '?' => ['parent_options' => '1', 'section_id' => $selectedId]]), 'data-error' => __('Could not load parent sections'), 'empty' => __('— Root —'), 'class' => 'form-select']) ?></div>
                <div class="col-12"><?= $this->Form->control('name', ['label' => __('Name'), 'class' => 'form-control']) ?></div>
                <div class="col-md-6"><?= $this->Form->control('slug', ['disabled' => $selectedSection->isSystem(), 'label' => __('Slug'), 'class' => 'form-control']) ?></div>
                <div class="col-md-6"><?= $this->Form->control('title', ['label' => __('Title'), 'class' => 'form-control']) ?></div>
                <div class="col-md-9"><?= $this->Form->control('layout_id', ['label' => __('Layout'), 'options' => $layouts, 'empty' => __('— No layout —'), 'class' => 'form-select']) ?></div>
                <div class="col-md-3"><?= $this->Form->control('priority', ['label' => __('Priority'), 'type' => 'number', 'class' => 'form-control']) ?></div>
            </div>
            <?php if (\Cake\Core\Configure::read('CakeStart.Localization.enabled', false)) { ?>
                <hr class="my-4">
                <?= $this->element('CakeStart.admin/localization_fields', ['section' => $selectedSection, 'effectiveLocale' => $effectiveLocale ?? null]) ?>
            <?php } ?>
            <hr class="my-4">
            <div class="row g-3">
                <div class="col-md-3"><?= $this->Form->control('controller', ['label' => __('Controller'), 'class' => 'form-control']) ?></div>
                <div class="col-md-3"><?= $this->Form->control('action', ['label' => __('Action'), 'class' => 'form-control']) ?></div>
                <div class="col-md-3"><?= $this->Form->control('prefix', ['label' => __('Prefix'), 'class' => 'form-control']) ?></div>
                <div class="col-md-3"><?= $this->Form->control('item_suffix', ['label' => __('Item suffix'), 'class' => 'form-control']) ?></div>
            </div>
        </fieldset>
        <fieldset class="cs-section-fields"<?= $canEditContent ? '' : ' disabled' ?>>
            <div class="row g-3">
                <div class="col-12"><?= $this->Form->control('content', ['label' => __('Content'), 'type' => 'textarea', 'rows' => 10, 'class' => 'form-control font-monospace']) ?></div>
            </div>
        </fieldset>
        <fieldset class="cs-section-fields"<?= $canEditSection ? '' : ' disabled' ?>>
            <div class="d-flex flex-wrap gap-4 my-3">
                <?= $this->Form->control('is_in_menu', ['label' => __('Show in menu'), 'type' => 'checkbox', 'class' => 'form-check-input']) ?>
            </div>
        </fieldset>
        <?php if ($canEditSection || $canEditContent) { ?>
            <div class="cs-section-save d-flex justify-content-end border-top py-3 mt-4">
                <?= $this->Form->button(__('Save'), ['class' => 'btn btn-primary btn-lg']) ?>
            </div>
        <?php } ?>
        <?= $this->Form->end() ?>

    <?php } elseif ($tab === 'seo') { ?>
        <?= $this->Form->create($selectedSection, ['url' => ['action' => 'index', '?' => ['section_id' => $selectedId, 'tab' => 'seo']]]) ?>
        <fieldset class="cs-section-fields"<?= $canEditSeo ? '' : ' disabled' ?>>
            <div class="row g-3">
                <div class="col-12"><?= $this->Form->control('meta_title', ['label' => __('Meta title'), 'class' => 'form-control']) ?></div>
                <div class="col-12"><?= $this->Form->control('meta_keywords', ['label' => __('Meta keywords'), 'type' => 'textarea', 'rows' => 3, 'class' => 'form-control']) ?></div>
                <div class="col-12"><?= $this->Form->control('meta_description', ['label' => __('Meta description'), 'type' => 'textarea', 'rows' => 4, 'class' => 'form-control']) ?></div>
            </div>
            <div class="d-flex flex-wrap gap-4 my-3">
                <?= $this->Form->control('is_indexable', ['label' => __('Allow indexing'), 'type' => 'checkbox', 'class' => 'form-check-input']) ?>
                <?= $this->Form->control('is_in_sitemap', ['label' => __('Include in sitemap'), 'type' => 'checkbox', 'class' => 'form-check-input']) ?>
            </div>
            <hr class="my-4">
            <h6><?= __('Sitemap') ?></h6>
            <?= $this->element('CakeStart.admin/sitemap_fields') ?>
        </fieldset>
        <?php if ($canEditSeo) { ?>
            <div class="cs-section-save d-flex justify-content-end border-top py-3 mt-4">
                <?= $this->Form->button(__('Save'), ['class' => 'btn btn-primary btn-lg']) ?>
            </div>
        <?php } ?>
        <?= $this->Form->end() ?>

    <?php } else { ?>
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div class="text-muted small"><?= __('Content blocks') ?>: <?= count($cells) ?></div>
            <a href="<?= $this->Url->build(['controller' => 'SectionCells', 'action' => 'add', '?' => ['section_id' => $selectedId, 'from' => 'sections']]) ?>"
               data-cs-modal class="btn btn-outline-primary" title="<?= h(__('Add cell')) ?>" aria-label="<?= h(__('Add cell')) ?>">
                <?= $this->Icon->svg('plus') ?>
            </a>
        </div>
        <?php if ($cells) { ?>
            <div class="table-responsive">
                <table class="table table-sm table-hover table-bordered align-middle">
                    <thead><tr><th class="cs-cell-sort-column"></th><th><?= __('Cell') ?></th><th><?= __('Content') ?></th><th class="cs-cell-actions-column"></th></tr></thead>
                    <tbody data-cs-sortable data-action="<?= $this->Url->build(['controller' => 'SectionCells', 'action' => 'priority', '?' => ['section_id' => $selectedId]]) ?>">
                    <?php foreach ($cells as $cell) { ?>
                        <?php
                        $preview = is_array($cell->params) ? ($cell->params['title'] ?? (array_values($cell->params)[0] ?? '')) : '';
                        $preview = is_scalar($preview) ? (string)$preview : '';
                        ?>
                        <tr data-id="<?= (int)$cell->id ?>" class="<?= !$cell->is_enabled ? 'cs-locked' : '' ?>">
                            <td class="text-center"><span class="cs-sort-handle" data-cs-sort-handle title="<?= h(__('Drag to change order')) ?>"><?= $this->Icon->svg('move') ?></span></td>
                            <td><strong><?= h($cell->cell) ?></strong><div class="text-muted small"><?= h($cell->action) ?></div></td>
                            <td class="text-muted small text-break"><?= $preview !== '' ? h(mb_strimwidth($preview, 0, 130, '…')) : '—' ?></td>
                            <td class="actions text-end">
                                <div class="btn-group">
                                    <?= $this->element('btn/switch', ['id' => $cell->id, 'is_enabled' => $cell->is_enabled, 'url' => ['controller' => 'SectionCells', 'action' => 'toggle', '?' => ['section_id' => $selectedId]]]) ?>
                                    <?= $this->element('btn/edit', ['url' => ['controller' => 'SectionCells', 'action' => 'edit', $cell->id, '?' => ['section_id' => $selectedId, 'from' => 'sections']], 'class' => 'btn-sm']) ?>
                                    <?= $this->element('btn/delete', ['url' => ['controller' => 'SectionCells', 'action' => 'delete', $cell->id, '?' => ['section_id' => $selectedId, 'from' => 'sections']], 'class' => 'btn-sm']) ?>
                                </div>
                            </td>
                        </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
        <?php } else { ?>
            <div class="border rounded p-4 text-muted"><?= __('No cells in this section') ?></div>
        <?php } ?>
    <?php } ?>
<?php } ?>
<?php $this->end(); ?>
<?= $this->element('CakeStart.admin/section_workspace', ['workspaceContent' => $this->fetch('sectionContent')]) ?>
