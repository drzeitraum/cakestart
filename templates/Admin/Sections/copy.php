<div class="modal-dialog modal-lg">
    <div class="modal-content">
        <div class="modal-header">
            <h4 class="modal-title"><?= __('Copy section') ?> — <?= h($source->name) ?></h4>
            <a href="#" class="ms-auto text-dark d-flex" data-bs-dismiss="modal" title="<?= h(__('Close')) ?>"
               aria-label="<?= h(__('Close')) ?>"><?= $this->Icon->svg('x') ?></a>
        </div>

        <?= $this->Form->create(null, ['data-cs-modal-form' => true]) ?>
        <div class="modal-body">
            <?php if ($error) { ?>
                <div class="alert alert-danger" role="alert"><?= h($error) ?></div>
            <?php } ?>

            <?= $this->Form->control('parent_id', ['label' => __('Parent section'), 'options' => $parentSections, 'empty' => __('— Root —'), 'value' => $parentId === false ? null : $parentId, 'class' => 'form-select']) ?>
            <?= $this->Form->control('name', ['label' => __('Name'), 'value' => $name, 'class' => 'form-control', 'required' => true, 'maxlength' => 255, 'autofocus' => true]) ?>
            <?= $this->Form->control('slug', ['label' => __('Slug'), 'value' => $slug, 'class' => 'form-control', 'required' => true, 'maxlength' => 255, 'pattern' => '[a-z0-9-]+']) ?>

            <div class="my-3">
                <?= $this->Form->control('include_children', ['type' => 'checkbox', 'label' => __('Include subsections'), 'checked' => $includeChildren, 'class' => 'form-check-input']) ?>
            </div>
            <?php if ($translationLocales): ?>
                <?= $this->Form->control('translation_locale', [
                    'label' => __('Copy as translation'), 'options' => $translationLocales,
                    'empty' => __('— Ordinary copy —'), 'value' => $translationLocale, 'class' => 'form-select',
                ]) ?>
                <p class="text-muted small"><?= __('Translation copies keep page types and original source IDs, inherit the selected language and start excluded from indexing and the sitemap. Content is not translated automatically.') ?></p>
            <?php endif; ?>
            <p class="text-muted small mb-0"><?= __('Copies start disabled. Section settings, content, SEO and Cells are copied. Collection records and uploaded files are not duplicated.') ?></p>
        </div>

        <div class="modal-footer">
            <?= $this->Form->button(__('Cancel'), ['class' => 'btn btn-secondary me-2', 'type' => 'button', 'data-bs-dismiss' => 'modal']) ?>
            <?= $this->Form->button(__('Copy'), ['class' => 'btn btn-primary btn-lg']) ?>
        </div>
        <?= $this->Form->end() ?>
    </div>
</div>
