<?= $this->Form->create(null, ['url' => $this->getRequest()->getUri()->getPath(), 'autocomplete' => 'on']) ?>

<?= $this->Form->control('username', ['label' => __('Username'), 'class' => 'form-control form-control-lg', 'autocomplete' => 'username', 'autofocus' => true]) ?>

<?= $this->Form->control('password', ['label' => __('Password'), 'class' => 'form-control form-control-lg', 'autocomplete' => 'current-password']) ?>

    <div class="d-grid mt-4">
        <?= $this->Form->button(__('Sign in'), ['class' => 'btn btn-lg btn-primary']) ?>
    </div>

<?= $this->Form->end() ?>
