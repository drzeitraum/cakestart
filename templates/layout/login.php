<!doctype html>
<html lang="en">
<head>
    <?= $this->Html->charset() ?>
    <meta name="referrer" content="no-referrer">
    <meta name="robots" content="noindex, nofollow">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= __('CakeStart Login') ?></title>

    <link rel="icon" href="<?= $this->Url->assetUrl('CakeStart.img/admin-favicon.ico') ?>" sizes="any">
    <link rel="stylesheet" href="<?= $this->Url->assetUrl('CakeStart.assets/bootstrap/bootstrap.min.css') ?>">
    <?= $this->Html->css(['CakeStart.login']) ?>

</head>
<body>

<div id="toast"><?= $this->Flash->render() ?></div>

<div class="container login-wrapper">
    <div class="row justify-content-center w-100">
        <div class="col-sm-10 col-md-6 col-lg-4">
            <div class="mb-3 text-center">
                <h2>CakeStart</h2>
            </div>

            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <h4 class="card-title mb-4"><?= __('Sign in') ?></h4>
                    <?= $this->fetch('content') ?>
                </div>
            </div>
        </div>
    </div>
</div>


<script src="<?= $this->Url->assetUrl('CakeStart.assets/bootstrap/bootstrap.bundle.min.js') ?>"></script>
<?= $this->Html->script('CakeStart.login', ['type' => 'module']) ?>

</body>
</html>
