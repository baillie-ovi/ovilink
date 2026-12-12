<?php $title = 'Reports · Admin'; ?>
<div class="page-head"><div><h1>Abuse reports</h1><p>Visitors can report any public page. Act on, or dismiss, each report.</p></div>
<nav class="seg"><?php foreach (['open' => 'Open', 'actioned' => 'Actioned', 'dismissed' => 'Dismissed'] as $k => $l): ?><a href="?status=<?= $k ?>" class="<?= $status === $k ? 'is-on' : '' ?>"><?= $l ?></a><?php endforeach; ?></nav></div>
<?php require __DIR__ . '/_nav.php'; ?>
<?php if (!$rows): ?><div class="card"><div class="empty"><?= icon('check') ?><h3>Nothing here</h3><p>No <?= e($status) ?> reports.</p></div></div><?php endif; ?>
<div class="stack">
<?php foreach ($rows as $r): ?>
<article class="card"><div class="card__body stack-sm">
    <div class="row row--between"><strong><a href="<?= e(url($r['slug'])) ?>" target="_blank" rel="noopener"><?= e($r['title']) ?></a> <span class="subtle">/<?= e($r['slug']) ?></span></strong><span class="pill pill--danger"><?= e($reasons[$r['reason']] ?? $r['reason']) ?></span></div>
    <p style="white-space:pre-wrap"><?= e($r['details']) ?></p>
    <p class="small subtle">Reported <?= e(human_ago((int) $r['created_at'])) ?><?= $r['reporter_email'] ? ' by ' . e($r['reporter_email']) : ' anonymously' ?> · page is <?= $r['is_published'] ? 'live' : 'hidden' ?></p>
    <?php if ($r['status'] === 'open'): ?>
    <form method="post" action="<?= e(path('admin/reports/' . $r['id'])) ?>" class="row"><?= csrf_field() ?>
        <input class="input grow" name="note" placeholder="Internal note (optional)" maxlength="1000">
        <button class="btn btn--sm" name="action" value="dismiss" type="submit">Dismiss</button>
        <button class="btn btn--sm btn--danger" name="action" value="unpublish" type="submit">Unpublish page</button>
        <button class="btn btn--sm btn--danger-solid" name="action" value="suspend" type="submit" data-confirm="Unpublish the page and suspend the owner’s account?">Suspend owner</button>
    </form>
    <?php else: ?><p class="small muted">Resolution: <?= e($r['resolution']) ?> · <?= e(human_ago((int) $r['resolved_at'])) ?></p><?php endif; ?>
</div></article>
<?php endforeach; ?>
</div>
