<?php
/** @var array $templates @var array $themes */
$title = 'New profile';
$firstTpl = array_key_first($templates);
$ex = path('examples');
?>
<div class="page-head">
    <div><h1><?= $welcome ? 'Welcome — let’s make your first page' : 'Create a profile' ?></h1><p>Three quick choices. The preview on the right is the real page renderer, so what you see is what you get.</p></div>
</div>
<form method="post" action="<?= e(path('dashboard/new')) ?>" class="newp" data-newp data-ex="<?= e($ex) ?>">
    <?= csrf_field() ?>
    <div class="newp__steps stack">
        <section class="card">
            <div class="card__head"><div><h2><span class="step-n">1</span> Start from a template</h2><p>Layout, blocks and styling you can change later.</p></div></div>
            <div class="card__body tpls" role="radiogroup" aria-label="Template">
                <?php foreach ($templates as $k => $t): ?>
                <label class="tpl">
                    <input type="radio" name="template" value="<?= e($k) ?>" data-persona="<?= e($t['persona']) ?>" data-theme="<?= e($t['theme']) ?>" data-design="<?= e(http_build_query(array_filter(['layout' => $t['design']['layout'] ?? null, 'bg_anim' => $t['design']['bg_anim'] ?? null, 'link_anim' => $t['design']['link_anim'] ?? null]))) ?>" <?= $k === $firstTpl ? 'checked' : '' ?>>
                    <span class="tpl__body"><strong><?= e($t['label']) ?></strong><span><?= e($t['blurb']) ?></span></span>
                    <span class="theme-card__check"><?= icon('check') ?></span>
                </label>
                <?php endforeach; ?>
            </div>
        </section>
        <section class="card">
            <div class="card__head"><div><h2><span class="step-n">2</span> Pick a theme</h2><p><?= count($themes) ?> themes — each shown live, using the template you chose.</p></div></div>
            <div class="card__body thm-grid" role="radiogroup" aria-label="Theme">
                <?php foreach ($themes as $key => $t): ?>
                <label class="thm">
                    <input type="radio" name="theme" value="<?= e($key) ?>" <?= $key === $templates[$firstTpl]['theme'] ? 'checked' : '' ?>>
                    <span class="thm__frame"><iframe tabindex="-1" aria-hidden="true" loading="lazy" title="" data-thm="<?= e($key) ?>" src="about:blank"></iframe></span>
                    <span class="thm__name"><strong><?= e($t['name']) ?></strong></span>
                    <span class="theme-card__check"><?= icon('check') ?></span>
                </label>
                <?php endforeach; ?>
            </div>
        </section>
        <section class="card">
            <div class="card__head"><div><h2><span class="step-n">3</span> Name your page</h2><p>This sets your link. You can change both any time.</p></div></div>
            <div class="card__body stack">
                <div class="field">
                    <label for="title">Name</label>
                    <input class="input" id="title" name="title" required maxlength="120" value="<?= e($user['name']) ?>" autocomplete="off">
                </div>
                <div class="field">
                    <label for="slug">Page URL</label>
                    <div class="input-group"><span class="prefix"><?= e(preg_replace('#^https?://#', '', url('/'))) ?></span><input class="input" id="slug" name="slug" required maxlength="64" pattern="[a-z0-9][a-z0-9_\-]*" value="<?= e($suggested) ?>" data-slug-from="#title" autocapitalize="off" spellcheck="false"></div>
                    <span class="help">Lowercase letters, numbers and hyphens. Your page will be at <strong data-url-preview><?= e(url($suggested)) ?></strong></span>
                </div>
                <div class="row row--end"><a class="btn" href="<?= e(path('dashboard')) ?>">Cancel</a><button class="btn btn--primary btn--lg" type="submit">Create page <?= icon('arrow-right') ?></button></div>
            </div>
        </section>
    </div>
    <aside class="newp__preview" aria-label="Live preview">
        <div class="pv-phone"><iframe data-pv title="Live preview of your template" src="about:blank"></iframe></div>
        <p class="help" style="text-align:center">Live preview — sample content</p>
    </aside>
</form>
