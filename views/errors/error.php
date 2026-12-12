<?php $title = (string) $status; ?>
<main class="mini mini--center" id="main">
    <div class="err-code"><?= (int) $status ?></div>
    <h1 style="margin:14px 0 8px"><?= e($message) ?></h1>
    <p class="muted"><?= $status === 404 ? 'The page may have moved, been unpublished, or never existed.' : ($status === 419 ? 'For your security, forms expire. Go back, refresh and try again.' : 'If this keeps happening, contact the site administrator.') ?></p>
    <p style="margin-top:22px" class="row" ><a class="btn" href="<?= e(path('/')) ?>">Home</a><?php if ($app->mode === 'app' && $app->auth()->check()): ?><a class="btn btn--primary" href="<?= e(path('dashboard')) ?>">Dashboard</a><?php endif; ?></p>
</main>
