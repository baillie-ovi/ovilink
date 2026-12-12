<?php $title = 'New profile'; ?>
<div class="page-head">
    <div><h1><?= $welcome ? 'Welcome — let’s make your first page' : 'Create a profile' ?></h1><p>Pick a name, a URL and a starting look. You can change everything later.</p></div>
</div>
<form method="post" action="<?= e(path('dashboard/new')) ?>" class="stack">
    <?= csrf_field() ?>
    <div class="card"><div class="card__body grid-2">
        <div class="field">
            <label for="title">Name</label>
            <input class="input" id="title" name="title" required maxlength="120" value="<?= e($user['name']) ?>" autocomplete="off">
            <span class="help">Your name, brand or project.</span>
        </div>
        <div class="field">
            <label for="slug">Page URL</label>
            <div class="input-group"><span class="prefix"><?= e(preg_replace('#^https?://#', '', url('/'))) ?></span><input class="input" id="slug" name="slug" required maxlength="64" pattern="[a-z0-9][a-z0-9_\-]*" value="<?= e($suggested) ?>" data-slug-from="#title" autocapitalize="off" spellcheck="false"></div>
            <span class="help">Lowercase letters, numbers, hyphens.</span>
        </div>
    </div></div>
    <div class="card">
        <div class="card__head"><div><h2>Start with</h2><p>A few example blocks to edit, or a blank page.</p></div></div>
        <div class="card__body">
            <div class="seg" role="radiogroup" aria-label="Starter content">
                <?php foreach (['blank' => 'Blank', 'creator' => 'Creator', 'business' => 'Business', 'musician' => 'Musician'] as $k => $l): ?>
                <label class="row" style="padding:0 12px;height:30px;cursor:pointer"><input type="radio" name="starter" value="<?= $k ?>" <?= $k === 'blank' ? 'checked' : '' ?>> <?= $l ?></label>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <div class="card">
        <div class="card__head"><div><h2>Theme</h2><p><?= count($themes) ?> hand-built themes. Each can be customised in the editor.</p></div></div>
        <div class="card__body themes">
            <?php $i = 0; foreach ($themes as $key => $t): ?>
            <label class="theme-card">
                <input type="radio" name="theme" value="<?= e($key) ?>" <?= $i++ === 0 ? 'checked' : '' ?>>
                <span class="theme-card__art" style="background:<?= e($t['bg']) ?>;<?= $t['bg_image'] !== 'none' ? 'background-image:' . e($t['bg_image']) : '' ?>">
                    <span class="theme-card__dot" style="background:<?= e($t['accent']) ?>"></span>
                    <?php for ($b = 0; $b < 3; $b++): $line = in_array($t['button'], ['rule', 'underline'], true); ?>
                    <span class="theme-card__bar" style="background:<?= $line || $t['button'] === 'outline' ? 'transparent' : e($b === 0 ? $t['accent'] : ($t['btn_bg'] ?? $t['surface'])) ?>;border:1.5px solid <?= $line ? 'transparent' : e($t['border']) ?>;<?= $line ? 'border-bottom-color:' . e($t['text']) . ';' : '' ?>border-radius:<?= $t['radius'] === '999px' ? '999px' : ($t['radius'] === '0px' ? '0' : '5px') ?>;<?= $t['button'] === 'hard' ? 'box-shadow:2px 2px 0 ' . e($t['border']) : '' ?>"></span>
                    <?php endfor; ?>
                </span>
                <span class="theme-card__meta"><strong><?= e($t['name']) ?></strong><span><?= e($t['tagline']) ?></span></span>
                <span class="theme-card__check"><?= icon('check') ?></span>
            </label>
            <?php endforeach; ?>
        </div>
    </div>
    <div class="row row--end"><a class="btn" href="<?= e(path('dashboard')) ?>">Cancel</a><button class="btn btn--primary btn--lg" type="submit">Create profile <?= icon('arrow-right') ?></button></div>
</form>
