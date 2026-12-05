<?php $this->assign('title', __('Cells')); ?>

<div class="d-flex align-items-center mb-3">
    <div>
        <h1 class="mb-0"><?= h($section->name) ?></h1>
        <div class="text-muted"><?= __('Cells') ?></div>
    </div>

    <div class="ms-auto d-flex gap-2">
        <a href="<?= $this->Url->build(['controller' => 'Sections', 'action' => 'index']) ?>"
           class="btn btn-outline-secondary">
            <?= __('Sections') ?>
        </a>

        <?= $this->element('btn/add', [
            'url' => ['?' => ['section_id' => $section->id]],
            'class' => 'btn-md',
        ]) ?>
    </div>
</div>

<?php if (count($cells)) { ?>
    <table class="table table-sm table-hover table-bordered align-middle">
        <thead>
        <tr>
            <th class="text-center" style="width:32px">↕</th>
            <th style="width:70px"><?= __('ID') ?></th>
            <th><?= __('Cell') ?></th>
            <th style="width:150px"><?= __('Action') ?></th>
            <th><?= __('Template') ?></th>
            <th><?= __('Params') ?></th>
            <th style="width:110px"></th>
        </tr>
        </thead>

        <tbody data-cs-sortable
               data-action="<?= $this->Url->build([
                   'action' => 'priority',
                   '?' => ['section_id' => $section->id],
               ]) ?>">

        <?php foreach ($cells as $cell) { ?>
            <tr data-id="<?= $cell->id ?>" class="<?= !$cell->is_enabled ? 'cs-locked' : '' ?>">
                <td class="text-center">
                    <span class="cs-sort-handle" data-cs-sort-handle>
                        <?= $this->Icon->svg('move') ?>
                    </span>
                </td>

                <td><?= $cell->id ?></td>

                <td>
                    <strong><?= h($cell->cell) ?></strong>
                </td>

                <td class="font-monospace"><?= h($cell->action) ?></td>

                <td class="font-monospace">
                    <?= h($cell->template ?: $cell->action) ?>
                </td>

                <td class="small font-monospace">
                    <?= $cell->params
                        ? h(json_encode($cell->params, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES))
                        : '<span class="text-muted">—</span>' ?>
                </td>

                <td class="actions text-end">
                    <div class="btn-group">
                        <?= $this->element('btn/switch', [
                            'id' => $cell->id,
                            'is_enabled' => $cell->is_enabled,
                            'url' => ['?' => ['section_id' => $section->id]],
                        ]) ?>

                        <?= $this->element('btn/edit', [
                            'url' => [$cell->id],
                            'class' => 'btn-sm',
                        ]) ?>

                        <?= $this->element('btn/delete', [
                            'url' => [$cell->id],
                            'class' => 'btn-sm',
                        ]) ?>
                    </div>
                </td>
            </tr>
        <?php } ?>
        </tbody>
    </table>
<?php } else { ?>
    <p class="text-muted"><?= __('No cells') ?></p>
<?php } ?>
