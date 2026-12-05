<ul class="navbar-nav mx-auto">
    <?php foreach (['Sections' => __('Sections'), 'Layouts' => __('Layouts'), 'Users' => __('Users')] as $controller => $title) { ?>
        <?php $url = ['plugin' => 'CakeStart', 'prefix' => 'Admin', 'controller' => $controller, 'action' => 'index']; ?>
        <?php if ($controller === 'Users' ? $this->Permission->isAdmin() : $this->Permission->canRoute($url)) { ?>
            <li class="nav-item"><?= $this->Html->link($title, $url, ['class' => 'nav-link']) ?></li>
        <?php } ?>
    <?php } ?>
    <?php $sitemapUrl = ['plugin' => 'CakeStart', 'prefix' => 'Admin', 'controller' => 'Tools', 'action' => 'sitemap']; ?>
    <?php if ($this->Permission->canRoute($sitemapUrl)) { ?>
        <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false"><?= __('Tools') ?></a>
            <ul class="dropdown-menu">
                <li><?= $this->Html->link(__('Sitemap'), $sitemapUrl, ['class' => 'dropdown-item']) ?></li>
            </ul>
        </li>
    <?php } ?>
</ul>
