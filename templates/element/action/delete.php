<?php
$message = $message ?? __('Are you sure you want to delete?');
?>
<div class="modal-dialog modal-lg">
    <div class="modal-content">

        <div class="modal-header bg-danger text-white">
            <h4 class="modal-title"><?= h($this->Text->actionEntityTitle()) ?></h4>

            <a href="#" class="ms-auto text-white d-flex" data-bs-dismiss="modal"
               title="<?= __('Close') ?>" aria-label="<?= __('Close') ?>">
                <?= $this->Icon->svg('x') ?>
            </a>
        </div>

        <?= $this->Form->create(null, ['data-cs-modal-form' => true]) ?>

        <div class="modal-body">
            <div class="row">
                <div class="offset-md-2 col-md-8 py-3">
                    <p class="mb-0"><?= h($message) ?></p>
                </div>
            </div>
        </div>

        <div class="modal-footer">
            <?= $this->Form->button(__('Cancel'), [
                'class' => 'btn btn-secondary me-2',
                'type' => 'button',
                'data-bs-dismiss' => 'modal',
            ]) ?>

            <?= $this->Form->button(__('Delete'), [
                'class' => 'btn btn-danger btn-lg',
            ]) ?>
        </div>

        <?= $this->Form->end() ?>

    </div>
</div>
