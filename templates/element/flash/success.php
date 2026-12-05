<?php
if (!isset($params['escape']) || $params['escape'] !== false) {
    $message = h($message);
}
?>
<div class="toast align-items-center text-bg-success border-0" role="alert" aria-live="assertive"
     aria-atomic="true" data-bs-autohide="true" data-bs-delay="10000">
    <div class="d-flex">
        <div class="toast-body">
            <?= $message ?>
        </div>
        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"
                aria-label="<?= __('Close') ?>"></button>
    </div>
</div>
