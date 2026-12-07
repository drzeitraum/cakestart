<?php $this->assign('title', __('Dashboard')); ?>
<div class="mb-4">
    <h1 class="mb-1"><?= __('Dashboard') ?></h1>
    <p class="text-secondary mb-0"><?= h(__('Welcome to CakeStart, {0}.', $user->get('username'))) ?></p>
</div>
<hr>

<?php if ($notice = \Cake\Core\Configure::read('CakeStart.Dashboard.notice')) { ?>
    <div class="alert alert-info">
        <?= h($notice) ?>
    </div>
<?php } ?>

<?php if ($statistics) { ?>
    <div class="row g-3 mb-4">
        <?php foreach ($statistics as $item) { ?>
            <div class="col-6 col-lg-3">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center gap-2 text-secondary mb-2">
                            <?php if (!empty($item['url'])) { ?>
                                <?= $this->Html->link($item['title'], $item['url']) ?>
                            <?php } else { ?>
                                <span><?= h($item['title']) ?></span>
                            <?php } ?>
                            <?= $this->Icon->svg($item['icon']) ?>
                        </div>
                        <div class="fs-2 fw-semibold"><?= $this->Number->format($item['count']) ?></div>
                    </div>
                </div>
            </div>
        <?php } ?>
    </div>
<?php } ?>

<div class="row g-3">
    <?php if ($system || $sitemapUrl) { ?>
        <div class="col-12 col-lg-6">
            <div class="card h-100">
                <div class="card-body">
                    <h2 class="h5 mb-3"><?= $this->Icon->svg('cog') ?> <?= __('System information') ?></h2>
                    <dl class="mb-0">
                        <?php foreach ($system as $label => $value) { ?>
                            <div class="d-flex justify-content-between gap-3 py-2 border-bottom">
                                <dt class="fw-normal text-secondary"><?= h($label) ?></dt>
                                <dd class="mb-0 text-end"><?= h($value) ?></dd>
                            </div>
                        <?php } ?>
                        <?php if ($sitemapUrl) { ?>
                            <div class="d-flex justify-content-between gap-3 py-2">
                                <dt class="fw-normal"><?= $this->Html->link(__('Sitemap'), $sitemapUrl) ?></dt>
                                <dd class="mb-0 <?= $sitemapAvailable ? 'text-success' : 'text-secondary' ?>"><?= $sitemapAvailable ? __('Available') : __('Not generated') ?></dd>
                            </div>
                        <?php } ?>
                    </dl>
                </div>
            </div>
        </div>
    <?php } ?>
    <?php if ($showLinks) { ?>
        <div class="col-12 col-lg-6">
            <div class="card h-100">
                <div class="card-body">
                    <h2 class="h5 mb-3"><?= $this->Icon->svg('link-intact') ?> <?= __('Quick links') ?></h2>
                    <div>
                        <?php foreach ([
                                           [__('View website'), '/'],
                                           [__('Documentation'), 'https://cakestart.dev/'],
                                           ['GitHub', 'https://github.com/drzeitraum/cakestart'],
                                       ] as $i => [$label, $url]) { ?>
                            <?= $this->Html->link(h($label) . $this->Icon->svg('external-link', 'cs-icon text-secondary small'), $url, ['class' => 'd-flex justify-content-between align-items-center gap-2 py-2' . ($i < 2 ? ' border-bottom' : ''), 'target' => '_blank', 'rel' => 'noopener noreferrer', 'escape' => false]) ?>
                        <?php } ?>
                    </div>
                </div>
            </div>
        </div>
    <?php } ?>
    <?php foreach ($customWidgets as $name => $widget) { ?>
        <div class="col-12">
            <?php try { ?>
                <?= $this->cell($widget['cell'], $widget['params'] ?? [])->render() ?>
            <?php } catch (\Throwable $e) { ?>
                <?php \Cake\Log\Log::error('Dashboard widget ' . $name . ': ' . $e->getMessage()); ?>
                <div class="alert alert-warning mb-0"><?= h(__('Widget unavailable: {0}', $name)) ?></div>
            <?php } ?>
        </div>
    <?php } ?>
</div>
