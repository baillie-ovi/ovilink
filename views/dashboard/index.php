<?php $title = 'Profiles'; ?>
<div class="page-head">
    <div><h1>Your profiles</h1><p>Every profile has its own URL, design, analytics and audience.</p></div>
    <div class="row">
        <form method="post" action="<?= e(path('dashboard/import')) ?>" enctype="multipart/form-data" class="row" data-import>
            <?= csrf_field() ?>
            <label class="btn"><?= icon('upload') ?>Import<input type="file" name="file" accept="application/json,.json" class="sr-only" data-autosubmit></label>
        </form>
        <?php if ($canCreate): ?><a class="btn btn--primary" href="<?= e(path('dashboard/new')) ?>"><?= icon('plus') ?>New profile</a><?php endif; ?>
    </div>
</div>
<div class="profiles">
    <?php foreach ($profiles as $p): $t = $p['theme_data']; $av = media_url($p['avatar']); ?>
    <article class="pcard">
        <div class="pcard__swatch" style="background:<?= e($t['bg']) ?>;<?= $t['bg_image'] !== 'none' ? 'background-image:' . e($t['bg_image']) : '' ?>">
            <div class="pcard__avatar"><?php if ($av): ?><img src="<?= e($av) ?>" alt=""><?php else: ?><?= e(mb_strtoupper(mb_substr($p['title'], 0, 1))) ?><?php endif; ?></div>
        </div>
        <div class="pcard__body">
            <h3><?= e($p['title']) ?><?php if ($p['verified_at']): ?><span class="pill pill--accent" title="Verified"><?= icon('badge') ?></span><?php endif; ?></h3>
            <a class="pcard__url" href="<?= e(url($p['slug'])) ?>" target="_blank" rel="noopener"><?= e(preg_replace('#^https?://#', '', url($p['slug']))) ?></a>
            <div class="row" style="margin-top:8px">
                <?= $p['is_published'] ? '<span class="pill pill--ok">Live</span>' : '<span class="pill">Draft</span>' ?>
                <span class="pill"><?= e($t['name']) ?></span>
                <span class="pill"><?= (int) $p['blocks_count'] ?> blocks</span>
            </div>
            <div class="pcard__stats">
                <div><strong><?= number_short($p['views7']) ?></strong>views · 7d</div>
                <div><strong><?= number_short($p['clicks7']) ?></strong>clicks · 7d</div>
            </div>
        </div>
        <div class="pcard__foot">
            <a class="btn btn--primary btn--sm grow" href="<?= e(path('dashboard/p/' . $p['id'])) ?>"><?= icon('pencil') ?>Edit</a>
            <a class="btn btn--sm" href="<?= e(path('dashboard/p/' . $p['id'] . '/analytics')) ?>" aria-label="Analytics for <?= e($p['title']) ?>"><?= icon('chart') ?></a>
            <?php if ($canCreate): ?><form method="post" action="<?= e(path('dashboard/p/' . $p['id'] . '/duplicate')) ?>"><?= csrf_field() ?><button class="btn btn--sm" type="submit" aria-label="Duplicate <?= e($p['title']) ?>" title="Duplicate"><?= icon('copy') ?></button></form><?php endif; ?>
            <a class="btn btn--sm" href="<?= e(path('dashboard/p/' . $p['id'] . '/settings')) ?>" aria-label="Settings for <?= e($p['title']) ?>"><?= icon('settings') ?></a>
        </div>
    </article>
    <?php endforeach; ?>
    <?php if ($canCreate): ?><a class="pcard pcard--new" href="<?= e(path('dashboard/new')) ?>"><?= icon('plus') ?>Create another profile</a><?php endif; ?>
</div>
