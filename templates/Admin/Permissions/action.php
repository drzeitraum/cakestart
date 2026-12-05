<div class="modal-dialog modal-lg">
    <div class="modal-content">
        <div class="modal-header">
            <h4 class="modal-title"><?= h($this->Text->actionEntityTitle()) ?></h4>
            <a href="#" class="ms-auto text-dark d-flex" data-bs-dismiss="modal" title="<?= h(__('Close')) ?>" aria-label="<?= h(__('Close')) ?>"><?= $this->Icon->svg('x') ?></a>
        </div>

        <?= $this->Form->create($permission, ['data-cs-modal-form' => true, 'novalidate' => true]) ?>
        <div class="modal-body">
            <div class="row"><div class="offset-md-2 col-md-8">
                    <?= $this->Form->control('code', ['label' => __('Code'), 'class' => 'form-control', 'readonly' => !$permission->isNew(), 'autofocus' => $permission->isNew()]) ?>
                    <?= $this->Form->control('type', ['label' => __('Type'), 'options' => ['url' => __('URL'), 'ui' => __('UI')], 'class' => 'form-select', 'disabled' => !$permission->isNew()]) ?>
                    <?= $this->Form->control('description', ['label' => __('Description'), 'type' => 'textarea', 'class' => 'form-control', 'rows' => 3]) ?>
                </div></div>
        </div>
        <div class="modal-footer">
            <?= $this->Form->button(__('Cancel'), ['class' => 'btn btn-secondary me-2', 'type' => 'button', 'data-bs-dismiss' => 'modal']) ?>
            <?= $this->Form->button(__('Save'), ['class' => 'btn btn-primary btn-lg']) ?>
        </div>
        <?= $this->Form->end() ?>
    </div>
</div>
