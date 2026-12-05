<?php
$target = $target ?? 'indexFilter';
$open = $open ?? false;
?>
<button type="button" class="btn <?= h($variant ?? 'btn-outline-secondary') ?> cs-filter-toggle" data-bs-toggle="collapse" data-bs-target="#<?= h($target) ?>"
        aria-expanded="<?= $open ? 'true' : 'false' ?>" aria-controls="<?= h($target) ?>"
        title="<?= h(__('Filters')) ?>" aria-label="<?= h(__('Filters')) ?>">
    <?= $this->Icon->svg('chevron-bottom') ?>
</button>
