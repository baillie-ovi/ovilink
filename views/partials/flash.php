<?php foreach ($app->flashes() as [$type, $msg]): ?>
<div class="toast toast--<?= $type === 'error' ? 'error' : 'ok' ?>" role="<?= $type === 'error' ? 'alert' : 'status' ?>" data-toast>
    <?= icon($type === 'error' ? 'alert' : 'check') ?><span><?= e($msg) ?></span>
    <button type="button" class="toast__close" aria-label="Dismiss" data-toast-close><?= icon('x') ?></button>
</div>
<?php endforeach; ?>
