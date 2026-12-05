<?php
/**
 * @var object $user
 */

$icon = $this->Url->assetUrl('CakeStart./css/assets/open-iconic/sprite.min.svg');
?>

<div class="modal-dialog modal-lg">
    <div class="modal-content">

        <div class="modal-header">
            <h4 class="modal-title"><?= h($this->Text->actionEntityTitle()) ?></h4>

            <a href="#" class="ms-auto text-dark d-flex" data-bs-dismiss="modal"
               title="<?= __('Close') ?>" aria-label="<?= __('Close') ?>">
                <svg class="cs-icon"><use href="<?= $icon ?>#x"></use></svg>
            </a>
        </div>

        <?= $this->Form->create($user, ['data-cs-modal-form' => true, 'novalidate' => true]) ?>

        <div class="modal-body">
            <div class="row">
                <div class="offset-md-2 col-md-8">
                    <?= $this->Form->control('username', ['class' => 'form-control', 'autofocus' => true]) ?>

                    <?= $this->Form->control('credential', [
                        'type' => 'text',
                        'label' => __('Password'),
                        'class' => 'form-control cs-password',
                        'autocomplete' => 'off',
                        'value' => '',
                    ]) ?>

                    <?php if (!$user->isNew()) { ?>
                        <div class="text-muted small mb-2"><?= __('Leave empty to keep the current password') ?></div>
                    <?php } ?>

                    <?php if ($loginPath) { ?>
                        <div class="mb-3">
                            <label class="form-label"><?= __('Personal login URL') ?></label>
                            <input type="text" class="form-control" readonly autocomplete="off"
                                   value="<?= h($this->Url->build($loginPath, ['fullBase' => true])) ?>" aria-label="<?= h(__('Personal login URL')) ?>">
                            <div class="form-text"><?= __('Active in personal login mode only.') ?></div>
                        </div>
                        <?= $this->Form->control('regenerate_login_key', ['type' => 'checkbox', 'checked' => false, 'label' => __('Regenerate personal login URL'), 'class' => 'form-check-input']) ?>
                        <div class="form-text mb-3"><?= __('The previous URL will stop working after saving.') ?></div>
                    <?php } ?>

                    <?= $this->Form->control('role_id', ['label' => __('Role'), 'options' => $roles, 'empty' => __('Select a role'), 'value' => $user->role_id ?? '', 'class' => 'form-select', 'disabled' => $isSelf]) ?>
                </div>
            </div>
        </div>

        <div class="modal-footer">
            <?= $this->Form->button(__('Cancel'), [
                'class' => 'btn btn-secondary me-2',
                'type' => 'button',
                'data-bs-dismiss' => 'modal',
            ]) ?>

            <?= $this->Form->button(__('Save'), ['class' => 'btn btn-primary btn-lg']) ?>
        </div>

        <?= $this->Form->end() ?>

    </div>
</div>
