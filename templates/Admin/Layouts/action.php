<div class="modal-dialog modal-lg">
    <div class="modal-content">
        <div class="modal-header">
            <h4 class="modal-title"><?= h($this->Text->actionEntityTitle()) ?></h4>
            <a href="#" class="ms-auto text-dark d-flex" data-bs-dismiss="modal" title="<?= __('Close') ?>" aria-label="<?= __('Close') ?>"><?= $this->Icon->svg('x') ?></a>
        </div>

        <?= $this->Form->create($layout, ['data-cs-modal-form' => true, 'novalidate' => true]) ?>

        <div class="modal-body">
            <div class="row"><div class="offset-md-1 col-md-10">
                    <?= $this->Form->control('name', ['label' => __('Name'), 'class' => 'form-control', 'autofocus' => true]) ?>
                    <?= $this->Form->control('parent_id', ['label' => __('Parent layout'), 'class' => 'form-select', 'options' => $parents, 'empty' => __('— Root layout —')]) ?>
                    <?= $this->Form->control('template', ['label' => __('Template'), 'class' => 'form-select', 'options' => $templates, 'empty' => __('Select a template')]) ?>
                </div></div>
        </div>

        <div class="modal-footer">
            <?= $this->Form->button(__('Cancel'), ['class' => 'btn btn-secondary me-2', 'type' => 'button', 'data-bs-dismiss' => 'modal']) ?>
            <?= $this->Form->button(__('Save'), ['class' => 'btn btn-primary btn-lg']) ?>
        </div>

        <?= $this->Form->end() ?>
    </div>
</div>
