<?php
/**
 * @var int $id
 * @var bool $is_enabled
 */
$large = ($size ?? null) === 'lg';
$url = $url ?? [];
$url += ['controller' => $this->getRequest()->getParam('controller'), 'action' => 'toggle'];
$url[] = $id;

$prefix = array_key_exists('prefix', $url) ? $url['prefix'] : $this->getRequest()->getParam('prefix');
if ($prefix === 'Admin' && !$this->Permission->canRoute($url)) {
    return;
}
?>

<div class="form-check form-switch<?= $large ? ' d-inline-flex align-items-center p-0 m-0' : ' pt-1' ?>">
    <input class="form-check-input<?= $large ? ' fs-5 m-0' : '' ?>"
           type="checkbox"
           id="<?= strtolower($url['controller'] . '-switch-' . $id) ?>"
           data-cs-switch
           aria-label="<?= h(__('Enabled')) ?>"
           <?php if (!empty($offTarget)) { ?>data-off-target="<?= h($offTarget) ?>"<?php } ?>
           data-url="<?= $this->Url->build($url) ?>"
        <?= $is_enabled ? 'checked' : '' ?>>
</div>
