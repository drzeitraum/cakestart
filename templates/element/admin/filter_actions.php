<div class="d-flex justify-content-end align-items-center gap-2 mt-3">
    <a href="<?= $this->Url->build($url ?? ['action' => 'index']) ?>" class="btn btn-secondary"
       title="<?= h(__('Reset')) ?>" aria-label="<?= h(__('Reset')) ?>">
        <?= $this->Icon->svg('x') ?>
    </a>
    <?= $this->Form->button(__('Apply'), ['class' => $applyClass ?? 'btn btn-success btn-lg fw-bold']) ?>
</div>
