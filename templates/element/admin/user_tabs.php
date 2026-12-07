<?php $controller = $this->getRequest()->getParam('controller'); ?>
<ul class="nav nav-tabs mb-3">
    <?php foreach (['Users' => __('Users'), 'Roles' => __('Roles'), 'Permissions' => __('Permissions')] as $name => $label) { ?>
        <?php $url = ['plugin' => 'CakeStart', 'prefix' => 'Admin', 'controller' => $name, 'action' => 'index']; ?>
        <?php if ($this->Permission->canRoute($url)) { ?>
            <li class="nav-item"><?= $this->Html->link($label, $url, ['class' => 'nav-link' . ($controller === $name ? ' active' : '')]) ?></li>
        <?php } ?>
    <?php } ?>
</ul>
