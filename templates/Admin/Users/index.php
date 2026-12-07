<?php $this->assign('title', __('Users')); $currentUserId = (int)$this->getRequest()->getAttribute('identity')->getIdentifier(); ?>
<?php $canManage = $this->Permission->isAdmin(); ?>
<?= $this->element('CakeStart.admin/user_tabs') ?>

<div class="d-flex align-items-center mb-3">
    <h1 class="mb-0"><?= __('Users') ?></h1>
    <?php if ($canManage) { ?>
        <div class="ms-auto"><?= $this->element('btn/add', ['btn' => 'md']) ?></div>
    <?php } ?>
</div>
<hr>

<?php if (count($users)) { ?>
    <?= $this->element('paginator_simple') ?>

    <table class="table table-sm table-hover table-bordered align-middle">
        <thead>
        <tr>
            <th style="width:80px"><?= __('ID') ?></th>
            <th><?= __('Username') ?></th>
            <th><?= __('Role') ?></th>
            <?php if ($canManage) { ?><th style="width:100px"></th><?php } ?>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($users as $user) { ?>
            <tr class="<?= !$user->is_enabled ? 'cs-locked' : '' ?>">
                <td><?= $user->id ?></td>
                <td><?= $this->Permission->canRoute(['action' => 'permissions']) ? $this->Html->link($user->username, ['action' => 'permissions', $user->id]) : h($user->username) ?></td>
                <td><?= $user->role ? h($user->role->name) : __('No role') ?></td>

                <?php if ($canManage) { ?>
                    <td class="text-end actions">
                        <div class="d-flex align-items-center justify-content-end gap-2">
                            <div class="btn-group">
                                <?php if ((int)$user->id !== $currentUserId) { ?><?= $this->element('btn/switch', ['id' => $user->id, 'is_enabled' => $user->is_enabled]) ?><?php } ?>
                                <?= $this->element('btn/edit', ['url' => [$user->id], 'class' => 'btn-sm']) ?>
                                <?php if ((int)$user->id !== $currentUserId) { ?><?= $this->element('btn/delete', ['url' => [$user->id], 'class' => 'btn-sm']) ?><?php } ?>
                            </div>
                        </div>
                    </td>
                <?php } ?>
            </tr>
        <?php } ?>
        </tbody>
    </table>

    <?= $this->element('paginator') ?>
<?php } else { ?>
    <p><?= __('Empty') ?></p>
<?php } ?>
