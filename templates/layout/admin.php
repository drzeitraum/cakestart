<?php
use Cake\Core\Plugin;

if (!empty($collectionWorkspace)) {
    $this->assign('title', __('Sections'));
}
$dashboardUrl = ['plugin' => 'CakeStart', 'prefix' => 'Admin', 'controller' => 'Dashboard', 'action' => 'index'];
$versionFile = Plugin::path('CakeStart') . 'VERSION.txt';
$version = is_readable($versionFile) ? trim((string)file_get_contents($versionFile)) : '';
?>
<!doctype html>
<html lang="en">
<head>
    <?= $this->Html->charset() ?>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $this->fetch('title') ?: 'CakeStart' ?></title>

    <?= $this->Html->script('CakeStart.modal-early', [
        'data-load-error' => __('Could not open the form. Please try again.'),
    ]) ?>
    <?= $this->Html->script('CakeStart.admin', ['type' => 'module']) ?>

    <link rel="icon" href="<?= $this->Url->assetUrl('CakeStart.img/admin-favicon.ico') ?>" sizes="any">
    <link rel="stylesheet" href="<?= $this->Url->assetUrl('CakeStart.assets/bootstrap/bootstrap.min.css') ?>">
    <?= $this->Html->css(['CakeStart.admin']) ?>

    <?= $this->fetch('meta') ?>
    <?= $this->fetch('css') ?>

    <?= $this->Html->meta('csrfToken', $this->request->getAttribute('csrfToken')) ?>
</head>
<body class="cs-admin-page">

<div id="toast" class="toast-container position-fixed bottom-0 end-0 p-3">
    <?php foreach ($this->getRequest()->getFlash()->consume('flash') ?? [] as $flash) {
        $element = $flash['element'] ?? 'flash/default';
        if (in_array($element, ['flash/default', 'flash/success', 'flash/error', 'flash/warning'], true)) {
            $element = 'CakeStart.' . $element;
        }
        echo $this->element($element, $flash);
    } ?>
</div>

<nav class="navbar navbar-expand-lg cs-admin-navbar" data-bs-theme="dark" aria-label="<?= h(__('Administration')) ?>">
    <div class="container-fluid cs-admin-shell">
        <?php if ($this->Permission->canRoute($dashboardUrl)) { ?>
            <a class="navbar-brand" href="<?= h($this->Url->build($dashboardUrl)) ?>"><span class="cs-admin-mark" aria-hidden="true">CS</span> CakeStart</a>
        <?php } else { ?>
            <span class="navbar-brand"><span class="cs-admin-mark" aria-hidden="true">CS</span> CakeStart</span>
        <?php } ?>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#adminMenu" aria-controls="adminMenu" aria-expanded="false" aria-label="<?= h(__('Toggle navigation')) ?>">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="adminMenu">
            <?= $this->element('CakeStart.admin/menu', ['collectionWorkspace' => !empty($collectionWorkspace)]) ?>

            <?php $identity = $this->getRequest()->getAttribute('identity'); ?>
            <?php if ($identity) { ?>
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item dropdown">
                        <button type="button" class="nav-link dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false"><?= h($identity->get('username')) ?></button>
                        <ul class="dropdown-menu dropdown-menu-end" data-bs-theme="light">
                            <li>
                                <?= $this->Form->postLink(__('Logout'), ['plugin' => 'CakeStart', 'prefix' => 'Admin', 'controller' => 'Users', 'action' => 'logout'], ['class' => 'dropdown-item']) ?>
                            </li>
                        </ul>
                    </li>
                </ul>
            <?php } ?>
        </div>
    </div>
</nav>

<main class="container py-4">
    <div class="cs-content">
        <?php if (!empty($collectionWorkspace)) { ?>
            <?= $this->element('CakeStart.admin/section_workspace', ['workspaceContent' => $this->fetch('content')]) ?>
        <?php } else { ?>
            <?= $this->fetch('content') ?>
        <?php } ?>
    </div>
</main>

<footer class="cs-admin-footer">
    <div class="container-fluid cs-admin-shell d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span>CakeStart<?= $version !== '' ? ' · ' . h($version) : '' ?></span>
    </div>
</footer>

<div class="modal fade" id="modal" tabindex="-1" aria-hidden="true"
     data-load-error="<?= h(__('Could not open the form. Please try again.')) ?>"
     data-submit-error="<?= h(__('The save result could not be confirmed. Check the list before submitting again.')) ?>">
    <div class="modal-dialog"></div>
</div>

<script src="<?= $this->Url->assetUrl('CakeStart.assets/bootstrap/bootstrap.bundle.min.js') ?>"></script>
<?= $this->fetch('script') ?>
</body>
</html>
