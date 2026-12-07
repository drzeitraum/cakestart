<?php
$request = $this->getRequest();
$controller = $request->getParam('plugin') === 'CakeStart' ? $request->getParam('controller') : null;
$inSections = $controller === 'Sections' || $controller === 'SectionCells' || !empty($collectionWorkspace);
$route = static fn(string $name, string $action = 'index'): array => [
    'plugin' => 'CakeStart', 'prefix' => 'Admin', 'controller' => $name, 'action' => $action,
];
$userLinks = [];
foreach (['Users' => __('Users'), 'Roles' => __('Roles'), 'Permissions' => __('Permissions')] as $name => $label) {
    $url = $route($name);
    if ($this->Permission->canRoute($url)) {
        $userLinks[$name] = ['title' => $label, 'url' => $url];
    }
}
$inUsers = in_array($controller, ['Users', 'Roles', 'Permissions'], true);
$sitemapUrl = $route('Tools', 'sitemap');
?>
<ul class="navbar-nav me-auto gap-lg-1">
    <?php foreach (['Sections' => __('Sections'), 'Layouts' => __('Layouts')] as $name => $title) { ?>
        <?php $url = $route($name); ?>
        <?php if ($this->Permission->canRoute($url)) { ?>
            <?php $active = $name === 'Sections' ? $inSections : $controller === $name; ?>
            <li class="nav-item"><?= $this->Html->link($title, $url, ['class' => 'nav-link' . ($active ? ' active' : '')] + ($active ? ['aria-current' => 'location'] : [])) ?></li>
        <?php } ?>
    <?php } ?>
    <?php if ($userLinks) { ?>
        <li class="nav-item dropdown">
            <button type="button" class="nav-link dropdown-toggle<?= $inUsers ? ' active' : '' ?>" data-bs-toggle="dropdown" aria-expanded="false"><?= __('Users') ?></button>
            <ul class="dropdown-menu" data-bs-theme="light">
                <?php foreach ($userLinks as $name => $item) { ?>
                    <?php $active = $controller === $name; ?>
                    <li><?= $this->Html->link($item['title'], $item['url'], ['class' => 'dropdown-item' . ($active ? ' active' : '')] + ($active ? ['aria-current' => 'location'] : [])) ?></li>
                <?php } ?>
            </ul>
        </li>
    <?php } ?>
    <?php if ($this->Permission->canRoute($sitemapUrl)) { ?>
        <li class="nav-item dropdown">
            <button type="button" class="nav-link dropdown-toggle<?= $controller === 'Tools' ? ' active' : '' ?>" data-bs-toggle="dropdown" aria-expanded="false"><?= __('Tools') ?></button>
            <ul class="dropdown-menu" data-bs-theme="light">
                <li><?= $this->Html->link(__('Sitemap'), $sitemapUrl, ['class' => 'dropdown-item' . ($controller === 'Tools' ? ' active' : '')] + ($controller === 'Tools' ? ['aria-current' => 'location'] : [])) ?></li>
            </ul>
        </li>
    <?php } ?>
    <li class="nav-item dropdown">
        <button type="button" class="nav-link dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false"><?= __('Help') ?></button>
        <ul class="dropdown-menu" data-bs-theme="light">
            <li><?= $this->Html->link(__('Documentation'), 'https://cakestart.dev/docs/', ['class' => 'dropdown-item', 'target' => '_blank', 'rel' => 'noopener noreferrer']) ?></li>
            <li><?= $this->Html->link(__('Report an issue'), 'https://github.com/drzeitraum/cakestart/issues', ['class' => 'dropdown-item', 'target' => '_blank', 'rel' => 'noopener noreferrer']) ?></li>
        </ul>
    </li>
</ul>
