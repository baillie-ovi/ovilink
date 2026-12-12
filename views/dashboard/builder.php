<?php
/** @var array $profile @var array $bootstrap */
$iconsSvg = [];
foreach ((require OVILINK_ROOT . '/views/partials/icons.php') as $k => $v) {
    $iconsSvg[$k] = '<svg class="i" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">' . $v . '</svg>';
}
$title = 'Editing ' . $profile['title'];
?>
<div class="bld" data-bld data-tab="<?= e(in_array($tab, ['blocks', 'design', 'page'], true) ? $tab : 'blocks') ?>" data-welcome="<?= $welcome ? '1' : '0' ?>">
    <header class="bld__bar">
        <a class="btn btn--ghost btn--icon" href="<?= e(path('dashboard')) ?>" aria-label="Back to profiles" title="All profiles"><?= icon('arrow-left') ?></a>
        <div class="bld__title grow">
            <strong data-title><?= e($profile['title']) ?></strong>
            <small class="bld__save" data-save aria-live="polite">All changes saved</small>
        </div>
        <span class="bld__url hide-sm"><?= icon('globe') ?><a href="<?= e(url($profile['slug'])) ?>" target="_blank" rel="noopener" data-public-url><?= e(preg_replace('#^https?://#', '', url($profile['slug']))) ?></a>
            <button type="button" class="btn btn--ghost btn--icon btn--sm" data-copy="<?= e(url($profile['slug'])) ?>" aria-label="Copy link"><?= icon('copy') ?></button></span>
        <div class="seg device-toggle" role="group" aria-label="Preview device">
            <button type="button" data-device-set="phone" aria-pressed="true" aria-label="Phone preview"><?= icon('phone') ?></button>
            <button type="button" data-device-set="desktop" aria-pressed="false" aria-label="Desktop preview"><?= icon('monitor') ?></button>
        </div>
        <button type="button" class="btn btn--icon hide-sm" data-open-qr aria-label="QR code" title="QR code"><?= icon('qr') ?></button>
        <a class="btn btn--icon hide-sm" href="<?= e(path('dashboard/p/' . $profile['id'] . '/analytics')) ?>" aria-label="Analytics" title="Analytics"><?= icon('chart') ?></a>
        <button type="button" class="btn btn--ghost btn--icon" data-ui-theme aria-label="Toggle light or dark mode"><?= icon('sun', 'i i-sun') ?><?= icon('moon', 'i i-moon') ?></button>
        <a class="btn btn--primary" href="<?= e(url($profile['slug'])) ?>" target="_blank" rel="noopener"><?= icon('external') ?><span class="hide-sm">View page</span></a>
    </header>
    <div class="bld__body">
        <section class="bld__panel" aria-label="Editor">
            <div class="bld__tabs" role="tablist">
                <button type="button" role="tab" data-tab-btn="blocks"><?= icon('layers') ?>Blocks</button>
                <button type="button" role="tab" data-tab-btn="design"><?= icon('palette') ?>Design</button>
                <button type="button" role="tab" data-tab-btn="page"><?= icon('settings') ?>Page</button>
            </div>
            <div class="bld__scroll"><div data-panel></div></div>
        </section>
        <section class="bld__canvas" aria-label="Live preview">
            <div class="device device--phone" data-device>
                <iframe data-frame title="Live preview of your page" src="about:blank"></iframe>
                <div class="preview-loading" aria-hidden="true"></div>
            </div>
        </section>
    </div>
    <div class="bld__mobilebar">
        <div class="seg" role="group" aria-label="Switch view">
            <button type="button" data-mobile-view="edit" aria-pressed="true"><?= icon('pencil') ?>Edit</button>
            <button type="button" data-mobile-view="preview" aria-pressed="false"><?= icon('eye') ?>Preview</button>
        </div>
    </div>
</div>

<dialog class="modal" id="add-dialog" aria-labelledby="add-title">
    <div class="modal__head"><h2 id="add-title">Add a block</h2><button type="button" class="btn btn--ghost btn--icon btn--sm" data-close aria-label="Close"><?= icon('x') ?></button></div>
    <div class="modal__body"></div>
</dialog>
<dialog class="modal" id="media-dialog" aria-labelledby="media-title">
    <div class="modal__head"><h2 id="media-title">Images</h2><button type="button" class="btn btn--ghost btn--icon btn--sm" data-close aria-label="Close"><?= icon('x') ?></button></div>
    <div class="modal__body"></div>
</dialog>
<dialog class="modal" id="qr-dialog" aria-labelledby="qr-title">
    <div class="modal__head"><h2 id="qr-title">QR code</h2><button type="button" class="btn btn--ghost btn--icon btn--sm" data-close aria-label="Close"><?= icon('x') ?></button></div>
    <div class="modal__body"></div>
</dialog>
<script type="application/json" id="bld-data"><?= json_out($bootstrap) ?></script>
<script type="application/json" id="bld-icons"><?= json_out($iconsSvg) ?></script>
