<?php $this->assign('title', __('Page not found') . ' | CakeStart'); ?>
<div class="text-center py-5">
    <div class="display-1 fw-bold text-secondary mb-3">404</div>
    <h1 class="h3"><?= __('Page not found') ?></h1>
    <p class="text-secondary mb-4"><?= __('The requested administration page does not exist or has been removed.') ?></p>
    <?= $this->Html->link(__('Back to Dashboard'), ['plugin' => 'CakeStart', 'prefix' => 'Admin', 'controller' => 'Dashboard', 'action' => 'index'], ['class' => 'btn btn-primary']) ?>
</div>
