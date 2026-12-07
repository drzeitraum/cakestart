<?php
$this->assign('title', $role->name);
$isAdmin = $role->code === 'admin';
?>

<?php $canManage = $this->Permission->isAdmin(); ?>
<?= $this->element('CakeStart.admin/user_tabs') ?>

<div class="row align-items-center mb-2">
    <div class="col small">
        <?php if ($this->Permission->canRoute(['action' => 'index'])) { ?><?= $this->Html->link('← ' . __('Roles'), ['action' => 'index']) ?><?php } ?>
    </div>

    <?php if ($canManage) { ?>
        <div class="col-auto">
            <div class="btn-group" role="group" aria-label="<?= h(__('Record actions')) ?>">
                <?php if (!$isAdmin) { ?>
                    <div class="h5">
                        <?= $this->element('btn/switch', ['id' => $role->id, 'is_enabled' => $role->is_enabled]) ?>
                    </div>
                <?php } ?>
                <?= $this->element('btn/edit', ['url' => [$role->id]]) ?>
            </div>
        </div>
    <?php } ?>
</div>

<h1 class="mb-2 text-break text-warning"><?= h($role->name) ?></h1>

<hr>

<?php if ($isAdmin) { ?>
    <p class="text-muted"><?= __('The administrator has full access. No individual role permissions are required.') ?></p>
<?php } else { ?>
    <?php if ($canManage) { ?>
        <?= $this->Form->create(null) ?>
    <?php } else { ?>
        <p class="text-muted"><?= __('Read-only access') ?></p>
    <?php } ?>
    <?php
    $groups = [];
    foreach ($permissions as $permission) {
        $group = substr($permission->code, 0, strrpos($permission->code, '.'));
        $groups[$group][] = $permission;
    }
    ?>
    <div data-permissions>
        <div class="d-flex flex-wrap gap-2 align-items-center mb-3">
            <div class="flex-grow-1">
                <input type="search" class="form-control" data-permission-search
                       placeholder="<?= h(__('Filter permissions...')) ?>"
                       aria-label="<?= h(__('Filter permissions')) ?>">
            </div>
            <div class="btn-group">
                <button type="button" class="btn btn-outline-secondary"
                        data-permission-expand><?= __('Expand all') ?></button>
                <button type="button" class="btn btn-outline-secondary"
                        data-permission-collapse><?= __('Collapse all') ?></button>
            </div>
        </div>

        <div class="accordion">
            <?php
            $groupIndex = 0;
            foreach ($groups as $group => $items) {
                $groupId = 'permission-group-' . ++$groupIndex;
                $assigned = count(array_filter($items, static fn($permission) => $permission->is_enabled && ($scopes[$permission->id] ?? 'none') === 'all'));
                ?>
                <div class="accordion-item" data-permission-group>

                    <h2 class="accordion-header">
                        <button type="button"
                                class="accordion-button collapsed bg-body-tertiary text-body py-2 px-3 gap-2"
                                data-permission-toggle aria-expanded="false" aria-controls="<?= h($groupId) ?>">
                            <span class="fw-semibold flex-grow-1 text-break"><?= h($group) ?></span>
                            <small class="text-muted text-nowrap" data-permission-count><?= $assigned ?>
                                / <?= count($items) ?></small>
                        </button>
                    </h2>

                    <div class="accordion-collapse collapse" id="<?= h($groupId) ?>" data-permission-body>
                        <div class="accordion-body p-0 table-responsive">
                            <table class="table table-sm table-hover align-middle mb-0">
                                <thead class="table-light">
                                <tr>
                                    <th class="w-50 ps-3"><?= __('Permission') ?></th>
                                    <th><?= __('Type') ?></th>
                                    <th class="w-25"><?= __('Description') ?></th>
                                    <th class="text-center pe-3"><?= __('Allow') ?></th>
                                </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($items as $permission) { ?>
                                    <tr data-permission-row="<?= h($permission->code) ?>"
                                        class="<?= !$permission->is_enabled ? 'cs-locked' : '' ?>">
                                        <td class="ps-3 text-break"><?= h($permission->code) ?></td>
                                        <td><?= h($permission->type) ?></td>
                                        <td class="text-break"><?= h($permission->description) ?></td>
                                        <td class="text-center pe-3">
                                            <div class="form-check form-switch d-inline-flex m-0">
                                                <input type="checkbox" class="form-check-input" name="allowed[]"
                                                       <?= !$canManage && $permission->is_enabled ? 'data-permission-readonly' : '' ?>
                                                       value="<?= (int)$permission->id ?>"
                                                       aria-label="<?= h($permission->code) ?>" <?= ($scopes[$permission->id] ?? 'none') === 'all' ? 'checked' : '' ?> <?= !$canManage || !$permission->is_enabled ? 'disabled' : '' ?>>
                                            </div>
                                        </td>
                                    </tr>
                                <?php } ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                </div>
            <?php } ?>
        </div>
        <p class="text-muted d-none mt-3" data-permission-empty><?= __('No matching permissions') ?></p>
    </div>

    <?php if (!$permissions) { ?>
        <p><?= __('No permissions have been registered yet') ?></p>
    <?php } ?>

    <?php if ($canManage) { ?>
        <?= $this->Form->hidden('complete', ['value' => '1']) ?>
        <div class="text-end mt-3">
            <?= $this->Form->button(__('Save'), ['class' => 'btn btn-primary']) ?>
        </div>
        <?= $this->Form->end() ?>
    <?php } ?>
<?php } ?>
