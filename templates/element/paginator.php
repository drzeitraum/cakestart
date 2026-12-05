<?php
$left = $this->Icon->svg('chevron-left', 'cs-icon fs-7');
$right = $this->Icon->svg('chevron-right', 'cs-icon fs-7');

$first = $left . $left;
$last = $right . $right;

$currentPage = $this->Paginator->current() ?? 1;
$perPage = $this->Paginator->param('perPage') ?? 20;
?>

<ul class="pagination mb-2"
    id="pagination"
    data-current="<?= $currentPage ?>"
    data-limit="<?= $perPage ?>">
    <?= $this->Paginator->first($first, ['escape' => false]) ?>
    <?= $this->Paginator->prev($left, ['escape' => false]) ?>
    <?= $this->Paginator->numbers() ?>
    <?= $this->Paginator->next($right, ['escape' => false]) ?>
    <?= $this->Paginator->last($last, ['escape' => false]) ?>
</ul>

<div class="small text-muted">
    <?= $this->Paginator->counter(__('Page {{page}} of {{pages}}, {{current}} of {{count}} records')) ?>
</div>
