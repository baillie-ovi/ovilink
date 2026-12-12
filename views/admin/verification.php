<?php $title = 'Verification · Admin'; ?>
<div class="page-head"><div><h1>Verification requests</h1><p>Only approve when the evidence links back to this page from an account or site the person clearly controls.</p></div></div>
<?php require __DIR__ . '/_nav.php'; ?>
<?php if (!$rows): ?><div class="card"><div class="empty"><?= icon('badge') ?><h3>No pending requests</h3></div></div><?php endif; ?>
<div class="stack">
<?php foreach ($rows as $r): ?>
<article class="card"><div class="card__body stack-sm">
    <div class="row row--between"><strong><a href="<?= e(url($r['slug'])) ?>" target="_blank" rel="noopener"><?= e($r['title']) ?></a> <span class="subtle">/<?= e($r['slug']) ?></span></strong><span class="small subtle"><?= e($r['email']) ?> · account <?= e(human_ago((int) $r['user_created'])) ?></span></div>
    <p style="white-space:pre-wrap"><?= \OviLink\Blocks\Types\TextBlock::format($r['evidence']) ?></p>
    <form method="post" action="<?= e(path('admin/verification/' . $r['id'])) ?>" class="row"><?= csrf_field() ?>
        <input class="input grow" name="note" placeholder="Note to the user (optional)" maxlength="1000">
        <button class="btn btn--sm" name="decision" value="reject" type="submit">Reject</button>
        <button class="btn btn--sm btn--primary" name="decision" value="approve" type="submit"><?= icon('check') ?>Approve</button>
    </form>
</div></article>
<?php endforeach; ?>
</div>
<?php if ($recent): ?><h2 style="margin:28px 0 12px">Recent decisions</h2><div class="table-wrap"><table class="table"><thead><tr><th>Profile</th><th>Decision</th><th>When</th></tr></thead><tbody>
<?php foreach ($recent as $r): ?><tr><td>/<?= e($r['slug']) ?></td><td><span class="pill <?= $r['status'] === 'approved' ? 'pill--ok' : 'pill--danger' ?>"><?= e($r['status']) ?></span></td><td class="small"><?= e(human_ago((int) $r['decided_at'])) ?></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?>
