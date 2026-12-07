<div class="modal-dialog modal-xl">
    <div class="modal-content">
        <div class="modal-header">
            <h4 class="modal-title"><?= h($this->Text->actionEntityTitle()) ?></h4>
            <a href="#" class="ms-auto text-dark d-flex" data-bs-dismiss="modal" title="<?= h(__('Close')) ?>"
               aria-label="<?= h(__('Close')) ?>"><?= $this->Icon->svg('x') ?></a>
        </div>

        <?= $this->Form->create($section, ['data-cs-modal-form' => true, 'novalidate' => true]) ?>

        <div class="modal-body">
            <ul class="nav nav-tabs mb-3" role="tablist">
                <li class="nav-item" role="presentation">
                    <a class="nav-link active" id="section-general-tab" data-bs-toggle="tab" href="#section-general" role="tab" aria-controls="section-general" aria-selected="true"><?= __('General') ?></a>
                </li>
                <li class="nav-item" role="presentation">
                    <a class="nav-link" id="section-seo-tab" data-bs-toggle="tab" href="#section-seo" role="tab" aria-controls="section-seo" aria-selected="false"><?= __('SEO') ?></a>
                </li>
                <?php if (!$section->isNew()) { ?>
                    <li class="nav-item" role="presentation">
                        <a class="nav-link" id="section-additional-tab" data-bs-toggle="tab" href="#section-additional" role="tab" aria-controls="section-additional" aria-selected="false"><?= __('Additional') ?></a>
                    </li>
                <?php } ?>
            </ul>

            <div class="row">
                <div class="offset-md-1 col-md-10">
                    <div class="tab-content">
                        <div class="tab-pane fade show active" id="section-general" role="tabpanel" aria-labelledby="section-general-tab">
                            <fieldset<?= $section->isNew() || $canEditSection ? '' : ' disabled' ?>>
                                <?= $this->Form->control('parent_id', ['disabled' => $section->isSystem(), 'label' => __('Parent section'), 'options' => $parentSections, 'empty' => __('— Root —'), 'class' => 'form-select']) ?>
                                <?= $this->Form->control('name', ['label' => __('Name'), 'class' => 'form-control', 'autofocus' => true]) ?>

                                <div class="row">
                                    <div class="col-md-6"><?= $this->Form->control('slug', ['label' => __('Slug'), 'disabled' => $section->isSystem(), 'class' => 'form-control']) ?></div>
                                    <div class="col-md-6"><?= $this->Form->control('title', ['label' => __('Title'), 'class' => 'form-control']) ?></div>
                                </div>

                                <?= $this->Form->control('layout_id', ['label' => __('Layout'), 'options' => $layouts, 'empty' => __('— No layout —'), 'class' => 'form-select']) ?>

                                <?php if (\Cake\Core\Configure::read('CakeStart.Localization.enabled', false)) { ?>
                                    <hr>
                                    <?= $this->element('CakeStart.admin/localization_fields', ['section' => $section]) ?>
                                <?php } ?>

                                <hr>

                                <div class="row">
                                    <div class="col-md-3"><?= $this->Form->control('controller', ['label' => __('Controller'), 'class' => 'form-control']) ?></div>
                                    <div class="col-md-3"><?= $this->Form->control('action', ['label' => __('Action'), 'class' => 'form-control']) ?></div>
                                    <div class="col-md-3"><?= $this->Form->control('prefix', ['label' => __('Prefix'), 'class' => 'form-control']) ?></div>
                                    <div class="col-md-3"><?= $this->Form->control('item_suffix', ['label' => __('Item suffix'), 'class' => 'form-control']) ?></div>
                                </div>

                                <div class="d-flex gap-4 my-2">
                                    <?= $this->Form->control('is_in_menu', ['label' => __('Show in menu'), 'type' => 'checkbox', 'class' => 'form-check-input']) ?>
                                </div>
                            </fieldset>

                            <?= $this->Form->control('content', ['label' => __('Content'), 'type' => 'textarea', 'rows' => 12, 'class' => 'form-control font-monospace', 'disabled' => !$canEditContent]) ?>
                        </div>

                        <div class="tab-pane fade" id="section-seo" role="tabpanel" aria-labelledby="section-seo-tab">
                            <fieldset<?= $canEditSeo ? '' : ' disabled' ?>>
                                <?= $this->Form->control('meta_title', ['label' => __('Meta title'), 'class' => 'form-control']) ?>
                                <?= $this->Form->control('meta_keywords', ['label' => __('Meta keywords'), 'type' => 'textarea', 'rows' => 3, 'class' => 'form-control']) ?>
                                <?= $this->Form->control('meta_description', ['label' => __('Meta description'), 'type' => 'textarea', 'rows' => 3, 'class' => 'form-control']) ?>

                                <div class="d-flex flex-wrap gap-4 my-3">
                                    <?= $this->Form->control('is_indexable', ['type' => 'checkbox', 'label' => __('Allow indexing'), 'class' => 'form-check-input']) ?>
                                    <?= $this->Form->control('is_in_sitemap', ['type' => 'checkbox', 'label' => __('Include in sitemap'), 'class' => 'form-check-input']) ?>
                                </div>
                                <hr class="my-4">
                                <h6><?= __('Sitemap') ?></h6>
                                <?= $this->element('CakeStart.admin/sitemap_fields') ?>
                            </fieldset>
                        </div>

                        <?php if (!$section->isNew()) { ?>
                            <div class="tab-pane fade" id="section-additional" role="tabpanel" aria-labelledby="section-additional-tab">
                                <div class="p-3 mb-3 bg-light border rounded text-secondary small">
                                    <div><?= __('ID') ?>: <?= h($section->id) ?></div>
                                    <div><?= __('Created') ?>: <?= h($section->created ?? '-') ?></div>
                                    <div><?= __('Modified') ?>: <?= h($section->modified ?? '-') ?></div>
                                </div>
                            </div>
                        <?php } ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="modal-footer">
            <?= $this->Form->button(__('Cancel'), ['class' => 'btn btn-secondary me-2', 'type' => 'button', 'data-bs-dismiss' => 'modal']) ?>
            <?= $this->Form->button(__('Save'), ['class' => 'btn btn-primary btn-lg']) ?>
        </div>
        <?= $this->Form->end() ?>
    </div>
</div>
