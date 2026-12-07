<?php
use Cake\Core\Configure;

if (!Configure::read('CakeStart.Localization.enabled', false)) {
    return;
}

$defaultLocale = (string)Configure::read('CakeStart.Localization.defaultLocale', 'en');
$locales = (array)Configure::read('CakeStart.Localization.locales', []);
$locales[$defaultLocale] ??= $defaultLocale;
if ($section->locale !== null) {
    $locales[$section->locale] ??= $section->locale;
}
?>
<div class="row g-3">
    <div class="col-md-4">
        <?= $this->Form->control('locale', [
            'label' => __('Language'), 'options' => $locales, 'class' => 'form-select',
            'empty' => __('Inherit'), 'disabled' => $section->isSystem(),
        ]) ?>
        <?php if (isset($effectiveLocale)) { ?>
            <div class="form-text"><?= h(__('Effective language: {0}', $effectiveLocale)) ?></div>
        <?php } ?>
    </div>
    <div class="col-md-4">
        <?= $this->Form->control('page_type', [
            'label' => __('Page type'), 'options' => [
                'regular' => __('Regular page'), 'home' => __('Home page'), '404' => __('404 — Page not found'),
            ], 'default' => 'regular', 'class' => 'form-select', 'disabled' => $section->isSystem(),
        ]) ?>
    </div>
    <div class="col-md-4">
        <?= $this->Form->control('translation_parent_id', [
            'label' => __('Translation source ID'), 'type' => 'number', 'min' => 1, 'class' => 'form-control',
            'disabled' => $section->isSystem(), 'required' => false,
        ]) ?>
    </div>
</div>
