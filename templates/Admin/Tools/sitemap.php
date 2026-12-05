<?php $this->assign('title', __('Sitemap')); ?>
<div class="d-flex align-items-center mb-3">
    <h1 class="mb-0"><?= __('Sitemap') ?></h1>
    <?php $generateUrl = ['action' => 'generateSitemap']; ?>
    <?php if ($this->Permission->canRoute($generateUrl)) { ?>
        <div class="ms-auto">
            <?= $this->Form->create(null, ['url' => $generateUrl, 'type' => 'post']) ?>
            <?= $this->Form->button(__('Generate'), ['class' => 'btn btn-lg btn-primary']) ?>
            <?= $this->Form->end() ?>
        </div>
    <?php } ?>
</div>
<hr>

<dl class="row">
    <dt class="col-sm-3"><?= __('File') ?></dt>
    <dd class="col-sm-9"><?= $this->Html->link('sitemap.xml', '/sitemap.xml', ['target' => '_blank', 'rel' => 'noopener']) ?></dd>
    <dt class="col-sm-3"><?= __('Status') ?></dt>
    <dd class="col-sm-9">
        <?php if (!$status['exists']) { ?>
            <span class="text-secondary"><?= __('Not generated') ?></span>
        <?php } elseif ($status['urls'] === null) { ?>
            <span class="text-warning"><?= __('File statistics unavailable') ?></span>
        <?php } else { ?>
            <span class="text-success"><?= __('Generated') ?></span>
        <?php } ?>
    </dd>
    <dt class="col-sm-3"><?= __('URLs') ?></dt>
    <dd class="col-sm-9"><?= $status['urls'] === null ? '—' : $this->Number->format($status['urls']) ?></dd>
    <dt class="col-sm-3"><?= __('XML files') ?></dt>
    <dd class="col-sm-9"><?= $status['files'] === null ? '—' : $this->Number->format($status['files']) ?></dd>
    <dt class="col-sm-3"><?= __('Last generated') ?></dt>
    <dd class="col-sm-9"><?= $status['modified'] === null ? '—' : h(gmdate('Y-m-d H:i:s', $status['modified']) . ' UTC') ?></dd>
</dl>
