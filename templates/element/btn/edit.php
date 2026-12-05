<?php
$url = $url ?? [];
$class = $class ?? '';

$url += [
    'controller' => $this->getRequest()->getParam('controller'),
    'action' => 'edit',
];

$url['?'] = array_merge(
    $this->getRequest()->getQuery(),
    $url['?'] ?? []
);

$prefix = array_key_exists('prefix', $url) ? $url['prefix'] : $this->getRequest()->getParam('prefix');
if ($prefix === 'Admin' && !$this->Permission->canRoute($url)) {
    return;
}
?>

<a href="<?= $this->Url->build($url) ?>"
   data-cs-modal
   class="btn btn-outline-primary <?= h($class) ?>"
   title="<?= __('Edit') ?>"
   aria-label="<?= __('Edit') ?>">
    <?= $this->Icon->svg('pencil') ?>
</a>
