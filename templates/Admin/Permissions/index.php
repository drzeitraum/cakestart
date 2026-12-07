<?php $this->assign('title', __('Permissions')); ?>
<?php $canManage = $this->Permission->isAdmin(); ?>
<?= $this->element('CakeStart.admin/user_tabs') ?>
<?php
$code = $this->getRequest()->getQuery('code');
$code = is_string($code) ? trim($code) : '';
$filterOpen = $code !== '' || $this->getRequest()->getQuery('filter') !== null;
?>
<div class="d-flex align-items-center mb-3">
    <h1 class="mb-0"><?= __('Permissions') ?></h1>
    <div class="btn-group ms-auto" role="group">
        <?php if ($canManage) { ?><?= $this->element('btn/add') ?><?php } ?>
        <?= $this->element('btn/filter', ['target' => 'permissionsFilter', 'open' => $filterOpen]) ?>
    </div>
</div>
<hr>

<div class="collapse<?= $filterOpen ? ' show' : '' ?>" id="permissionsFilter">
    <?= $this->Form->create(null, ['type' => 'get', 'url' => ['action' => 'index'], 'class' => 'mb-4']) ?>
    <?= $this->Form->hidden('filter', ['value' => 1]) ?>
    <?php foreach (['sort', 'direction', 'limit'] as $field) { ?>
        <?php $value = $this->getRequest()->getQuery($field); ?>
        <?php if (is_scalar($value) && (string)$value !== '') { ?>
            <?= $this->Form->hidden($field, ['value' => (string)$value]) ?>
        <?php } ?>
    <?php } ?>
    <div class="row row-cols-1 row-cols-md-2 row-cols-xl-4 g-3">
        <div class="col"><?= $this->Form->control('code', ['label' => __('Permission code'), 'type' => 'text', 'value' => $code, 'class' => 'form-control']) ?></div>
    </div>
    <?= $this->element('admin/filter_actions') ?>
    <?= $this->Form->end() ?>
</div>

<?php if (count($permissions)) { ?>
    <?= $this->element('paginator_simple') ?>
    <div class="table-responsive"><table class="table table-sm table-hover table-bordered align-middle">
            <thead><tr><th><?= __('ID') ?></th><th><?= __('Code') ?></th><th><?= __('Type') ?></th><th><?= __('Description') ?></th><?php if ($canManage) { ?><th></th><?php } ?></tr></thead>
            <tbody>
            <?php foreach ($permissions as $permission) { ?>
                <tr class="<?= !$permission->is_enabled ? 'cs-locked' : '' ?>">
                    <td><?= (int)$permission->id ?></td><td><?= h($permission->code) ?></td><td><?= h($permission->type) ?></td><td><?= h($permission->description) ?></td>
                    <?php if ($canManage) { ?>
                        <td class="text-end text-nowrap actions"><div class="btn-group">
                                <?= $this->element('btn/switch', ['id' => $permission->id, 'is_enabled' => $permission->is_enabled]) ?>
                                <?= $this->element('btn/edit', ['url' => [$permission->id], 'class' => 'btn-sm']) ?>
                                <?= $this->element('btn/delete', ['url' => [$permission->id], 'class' => 'btn-sm']) ?>
                            </div></td>
                    <?php } ?>
                </tr>
            <?php } ?>
            </tbody>
        </table></div>
    <?= $this->element('paginator') ?>
<?php } else { ?><p><?= __('Empty') ?></p><?php } ?>
