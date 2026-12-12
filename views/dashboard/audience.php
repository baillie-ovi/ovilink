<?php $title = 'Audience · ' . $profile['title']; ?>
<div class="page-head">
    <div><h1>Subscribers</h1><p><?= number_format($total) ?> people signed up through email blocks on <?= e($profile['title']) ?>.</p></div>
    <?php if ($total): ?><a class="btn btn--primary" href="<?= e(path('dashboard/p/' . $profile['id'] . '/audience.csv')) ?>"><?= icon('download') ?>Export CSV</a><?php endif; ?>
</div>
<?php if (!$rows): ?>
<div class="card"><div class="empty"><?= icon('inbox') ?><h3>No subscribers yet</h3><p>Add an <strong>Email signup</strong> block to start building your list.</p><p style="margin-top:14px"><a class="btn btn--primary" href="<?= e(path('dashboard/p/' . $profile['id'])) ?>">Open editor</a></p></div></div>
<?php else: ?>
<div class="table-wrap"><table class="table">
    <thead><tr><th>Email</th><th>Name</th><th>Joined (UTC)</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
        <tr><td><?= e($r['email']) ?></td><td><?= e($r['name'] ?? '—') ?></td><td class="nowrap"><?= e(gmdate('j M Y H:i', (int) $r['created_at'])) ?></td>
        <td class="num"><form method="post" action="<?= e(path('dashboard/p/' . $profile['id'] . '/audience/' . $r['id'] . '/delete')) ?>"><?= csrf_field() ?><button class="btn btn--ghost btn--sm" type="submit" data-confirm="Remove <?= e($r['email']) ?> from this list?" aria-label="Remove <?= e($r['email']) ?>"><?= icon('trash') ?></button></form></td></tr>
    <?php endforeach; ?>
    </tbody>
</table></div>
<p class="help" style="margin-top:12px">You are responsible for how you use these addresses. Only email people about what they signed up for, and honour unsubscribe requests.</p>
<?php endif; ?>
