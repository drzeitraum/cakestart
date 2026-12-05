<?php
$frequencies = ['always' => __('Always'), 'hourly' => __('Hourly'), 'daily' => __('Daily'), 'weekly' => __('Weekly'), 'monthly' => __('Monthly'), 'yearly' => __('Yearly'), 'never' => __('Never')];
$priorities = [];
for ($i = 10; $i >= 0; $i--) {
    $value = number_format($i / 10, 1, '.', '');
    $priorities[$value] = $value;
}
?>
<div class="row g-3">
    <div class="col-md-6"><?= $this->Form->control('sitemap_changefreq', ['type' => 'select', 'label' => __('Change frequency'), 'options' => $frequencies, 'empty' => __('Inherit'), 'class' => 'form-select']) ?></div>
    <div class="col-md-6"><?= $this->Form->control('sitemap_priority', ['type' => 'select', 'label' => __('Sitemap priority'), 'options' => $priorities, 'empty' => __('Inherit'), 'class' => 'form-select']) ?></div>
</div>
