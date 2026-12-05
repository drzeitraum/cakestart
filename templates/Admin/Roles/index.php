<?php $this->assign('title', __('Roles')); ?>
<?= $this->element('CakeStart.admin/user_tabs') ?>
<div class="d-flex align-items-center mb-3">
    <h1 class="mb-0"><?= __('Roles') ?></h1>
    <div class="ms-auto"><?= $this->element('btn/add', ['btn' => 'md']) ?></div>
</div>
<hr>

<?php if (count($roles)) { ?>
    <?= $this->element('paginator_simple') ?>
    <div class="table-responsive"><table class="table table-sm table-hover table-bordered align-middle">
            <thead><tr><th><?= __('ID') ?></th><th><?= __('Name') ?></th><th><?= __('Code') ?></th><th><?= __('Description') ?></th><th></th></tr></thead>
            <tbody>
            <?php foreach ($roles as $role) { ?>
                <tr class="<?= !$role->is_enabled ? 'cs-locked' : '' ?>">
                    <td><?= (int)$role->id ?></td>
                    <td><?= $this->Html->link($role->name, ['action' => 'view', $role->id]) ?></td>
                    <td><?= h($role->code) ?></td><td><?= h($role->description) ?></td>
                    <td class="text-end text-nowrap actions"><div class="btn-group">
                            <?php if ($role->code !== 'admin') { ?><?= $this->element('btn/switch', ['id' => $role->id, 'is_enabled' => $role->is_enabled]) ?><?php } ?>
                            <?= $this->element('btn/edit', ['url' => [$role->id], 'class' => 'btn-sm']) ?>
                            <?php if ($role->code !== 'admin') { ?><?= $this->element('btn/delete', ['url' => [$role->id], 'class' => 'btn-sm']) ?><?php } ?>
                        </div></td>
                </tr>
            <?php } ?>
            </tbody>
        </table></div>
    <?= $this->element('paginator') ?>
<?php } else { ?><p><?= __('Empty') ?></p><?php } ?>
