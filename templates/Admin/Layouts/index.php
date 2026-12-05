<?php $this->assign('title', __('Layouts')); ?>

<div class="d-flex align-items-center mb-3">
    <h1 class="mb-0"><?= __('Layouts') ?></h1>
    <div class="ms-auto"><?= $this->element('btn/add', ['class' => 'btn-md']) ?></div>
</div>
<hr>

<?php if ($tree) { ?>
    <table class="table table-sm table-hover table-bordered align-middle mb-0">
        <thead><tr><th style="width:80px"><?= __('ID') ?></th><th><?= __('Name') ?></th><th><?= __('Template') ?></th><th style="width:110px"></th></tr></thead>
        <tbody>
        <?php
        $renderTree = function (array $items, int $level = 0) use (&$renderTree) {
            foreach ($items as $layout) { ?>
                <tr class="<?= !$layout->is_enabled ? 'cs-locked' : '' ?>">
                    <td><?= $layout->id ?></td>
                    <td><?= str_repeat('— ', $level) ?><strong><?= h($layout->name) ?></strong></td>
                    <td class="small text-muted"><?= h($this->Text->truncate((string)$layout->template, 100)) ?></td>
                    <td class="actions text-end"><div class="btn-group">
                            <?= $this->element('btn/switch', ['id' => $layout->id, 'is_enabled' => $layout->is_enabled]) ?>
                            <?= $this->element('btn/edit', ['url' => [$layout->id], 'class' => 'btn-sm']) ?>
                            <?= $this->element('btn/delete', ['url' => [$layout->id], 'class' => 'btn-sm']) ?>
                        </div></td>
                </tr>
                <?php $renderTree($layout->children ?? [], $level + 1); ?>
            <?php }
        };
        $renderTree($tree);
        ?>
        </tbody>
    </table>
<?php } else { ?>
    <div class="text-muted small"><?= __('No layouts') ?></div>
<?php } ?>
