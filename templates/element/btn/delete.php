<?php
$url = $url ?? [];
$class = $class ?? '';

$url += ['controller' => $this->getRequest()->getParam('controller'), 'action' => 'delete'];
$url['?'] = array_merge($this->getRequest()->getQuery(), $url['?'] ?? []);

$prefix = array_key_exists('prefix', $url) ? $url['prefix'] : $this->getRequest()->getParam('prefix');
if ($prefix === 'Admin' && !$this->Permission->canRoute($url)) {
    return;
}
?>
<a href="<?= $this->Url->build($url) ?>" data-cs-modal
   class="btn btn-outline-danger <?= h($class) ?>"
   title="<?= __('Delete') ?>" aria-label="<?= __('Delete') ?>">
    <?= $this->Icon->svg('x') ?>
</a>
