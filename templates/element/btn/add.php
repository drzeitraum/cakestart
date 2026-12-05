<?php
$url = $url ?? [];
$url += ['controller' => $this->getRequest()->getParam('controller'), 'action' => 'add'];
$url['?'] = array_merge($this->getRequest()->getQuery(), $url['?'] ?? []);

$prefix = array_key_exists('prefix', $url) ? $url['prefix'] : $this->getRequest()->getParam('prefix');
if ($prefix === 'Admin' && !$this->Permission->canRoute($url)) {
    return;
}
?>
<a href="<?= $this->Url->build($url) ?>" data-cs-modal
   class="btn<?= isset($btn) ? ' btn-' . h($btn) : '' ?> btn-outline-primary"
   title="<?= __('Add') ?>" aria-label="<?= __('Add') ?>">
    <?= $this->Icon->svg('plus') ?>
</a>
