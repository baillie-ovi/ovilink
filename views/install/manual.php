<?php $title = 'Almost done'; ?>
<main class="mini" id="main">
    <h1>Almost done</h1>
    <p class="muted" style="margin:8px 0 16px">OviLink couldn’t write its configuration file. Create <code><?= e($path) ?></code> with exactly this content (keep it private), then open the site again.</p>
    <textarea class="textarea input--mono" rows="12" readonly><?= e($content) ?></textarea>
    <p style="margin-top:14px"><a class="btn btn--primary" href="<?= e(path('login')) ?>">I’ve created it — continue</a></p>
</main>
