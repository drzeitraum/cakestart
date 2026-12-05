<div class="modal-dialog modal-lg">
    <div class="modal-content">

        <?= $this->Form->create($cell, [
            'data-cs-modal-form' => true,
            'data-cs-cell-form' => true,
            'data-cs-cell-meta-url' => $this->Url->build(['action' => 'meta']),
            'novalidate' => true,
        ]) ?>

        <div class="modal-header">
            <h4 class="modal-title">
                <?= $cell->isNew() ? __('Add section cell') : __('Edit section cell') ?>
            </h4>

            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>

        <div class="modal-body">
            <div class="row">
                <div class="offset-md-1 col-md-10">

                    <div class="mb-3">
                        <strong><?= h($section->name) ?></strong>
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <?= $this->Form->control('cell', [
                                'options' => $cellOptions,
                                'class' => 'form-select',
                                'data-cs-cell-name' => true,
                            ]) ?>
                        </div>

                        <div class="col-md-4">
                            <?= $this->Form->control('action', [
                                'options' => $actions,
                                'class' => 'form-select',
                                'data-cs-cell-action' => true,
                            ]) ?>
                        </div>

                        <div class="col-md-4">
                            <?= $this->Form->control('template', [
                                'options' => $templates,
                                'class' => 'form-select',
                                'data-cs-cell-template' => true,
                            ]) ?>
                        </div>
                    </div>

                    <hr>

                    <div data-cs-cell-params>
                        <?php foreach ($cell->getError('params') as $error) { ?>
                            <?php if (is_string($error)) { ?><div class="text-danger mb-2"><?= h($error) ?></div><?php } ?>
                        <?php } ?>
                        <?php foreach ($paramMeta as $parameter) { ?>
                            <?php
                            $name = $parameter['name'];
                            $value = array_key_exists($name, $paramValues) ? $paramValues[$name] : ($parameter['default'] ?? '');
                            if (!is_scalar($value)) $value = '';
                            $type = $parameter['type'];

                            $options = [
                                'label' => ucfirst(str_replace('_', ' ', $name)),
                                'value' => $value,
                                'required' => $parameter['required'] && $type !== 'bool',
                            ];

                            if ($type === 'bool') {
                                $options['value'] = 1;
                                $options += [
                                    'type' => 'checkbox',
                                    'class' => 'form-check-input',
                                    'checked' => filter_var($value, FILTER_VALIDATE_BOOLEAN),
                                ];
                            } elseif ($type === 'int') {
                                $options += [
                                    'type' => 'number',
                                    'class' => 'form-control',
                                ];
                            } elseif ($type === 'float') {
                                $options += [
                                    'type' => 'number',
                                    'step' => 'any',
                                    'class' => 'form-control',
                                ];
                            } else {
                                $options['class'] = 'form-control';
                            }
                            ?>

                            <?= $this->Form->control('params.' . $name, $options) ?>
                        <?php } ?>

                        <?php if (!$paramMeta) { ?>
                            <div class="text-muted mb-3">
                                <?= __('This action has no parameters') ?>
                            </div>
                        <?php } ?>
                    </div>


                </div>
            </div>
        </div>

        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                <?= __('Cancel') ?>
            </button>

            <?= $this->Form->button(__('Save'), [
                'class' => 'btn btn-lg btn-primary',
            ]) ?>
        </div>

        <?= $this->Form->end() ?>
    </div>
</div>
