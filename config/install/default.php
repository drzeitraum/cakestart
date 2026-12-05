<?php
$title = $pageMeta['title'] ?? ($section->meta_title ?: $section->title ?: $section->name);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($title) ?></title>
    <?php if (!empty($pageMeta['description'])): ?>
        <meta name="description" content="<?= h($pageMeta['description']) ?>">
    <?php endif; ?>
    <?php if (!empty($pageMeta['keywords'])): ?>
        <meta name="keywords" content="<?= h($pageMeta['keywords']) ?>">
    <?php endif; ?>
    <?php if (!empty($pageMeta['canonical'])): ?>
        <link rel="canonical" href="<?= h($pageMeta['canonical']) ?>">
    <?php endif; ?>
    <link rel="stylesheet" href="<?= h($this->Url->assetUrl('CakeStart.assets/bootstrap/bootstrap.min.css')) ?>">
</head>
<body>
<header class="border-bottom py-3">
    <div class="container"><a href="<?= h($this->Url->build('/')) ?>">CakeStart</a></div>
</header>
<main class="container py-4"><?= $content ?></main>
</body>
</html>
