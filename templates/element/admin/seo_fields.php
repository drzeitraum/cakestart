<?= $this->Form->control('meta_title', ['label' => __('Meta title'), 'class' => 'form-control']) ?>
<?= $this->Form->control('meta_description', ['label' => __('Meta description'), 'type' => 'textarea', 'rows' => 2, 'class' => 'form-control']) ?>
<div class="d-flex flex-wrap gap-4 my-3">
    <?= $this->Form->control('is_indexable', ['type' => 'checkbox', 'label' => __('Allow indexing'), 'class' => 'form-check-input']) ?>
    <?= $this->Form->control('is_in_sitemap', ['type' => 'checkbox', 'label' => __('Include in sitemap'), 'class' => 'form-check-input']) ?>
</div>
<hr class="my-4">
<h6><?= __('Sitemap') ?></h6>
<?= $this->element('CakeStart.admin/sitemap_fields') ?>
