<?php $title = 'Admin'; ?>
<div class="page-head"><div><h1>Administration</h1><p>Platform health, people and moderation.</p></div>
    <form method="post" action="<?= e(path('admin/backup')) ?>"><?= csrf_field() ?><button class="btn" type="submit"><?= icon('download') ?>Download backup</button></form></div>
<?php require __DIR__ . '/_nav.php'; ?>
<div class="stats">
    <div class="stat"><div class="stat__label"><?= icon('users') ?>Users</div><div class="stat__value"><?= number_format($counts['users']) ?></div><div class="small subtle">+<?= $newUsers7 ?> this week</div></div>
    <div class="stat"><div class="stat__label"><?= icon('layers') ?>Profiles</div><div class="stat__value"><?= number_format($counts['profiles']) ?></div><div class="small subtle"><?= number_format($counts['blocks']) ?> blocks</div></div>
    <div class="stat"><div class="stat__label"><?= icon('eye') ?>Views · 7d</div><div class="stat__value"><?= number_short($views7) ?></div><div class="small subtle"><?= number_short($clicks7) ?> clicks</div></div>
    <div class="stat"><div class="stat__label"><?= icon('flag') ?>Needs attention</div><div class="stat__value"><?= $counts['reports'] + $counts['verification'] ?></div><div class="small subtle"><?= $counts['reports'] ?> reports · <?= $counts['verification'] ?> verifications</div></div>
</div>
<div class="grid-2">
    <section class="card"><div class="card__head"><h2>System health</h2></div><div class="card__body"><ul class="checklist">
        <?php foreach ($health as [$label, $value, $ok]): ?><li class="<?= $ok ? 'ok' : 'no' ?>"><span class="tick"><?= icon($ok ? 'check' : 'alert') ?></span><span><strong><?= e($label) ?></strong><br><span class="small muted"><?= e($value) ?></span></span></li><?php endforeach; ?>
    </ul></div></section>
    <div class="stack">
        <section class="card"><div class="card__head"><h2>Newest users</h2><a class="btn btn--sm btn--ghost" href="<?= e(path('admin/users')) ?>">All users</a></div><div class="card__body">
            <ul class="checklist"><?php foreach ($recentUsers as $u): ?><li><span class="tick" style="background:var(--panel-2)"><?= icon('user') ?></span><span><strong><?= e($u['name']) ?></strong> <span class="subtle small"><?= e($u['email']) ?> · <?= e(human_ago((int) $u['created_at'])) ?></span></span></li><?php endforeach; ?></ul>
        </div></section>
        <section class="card"><div class="card__head"><h2>Integrations</h2></div><div class="card__body"><ul class="checklist">
            <?php foreach ($integrations as $i): ?><li class="<?= $i->configured() ? 'ok' : 'no' ?>"><span class="tick"><?= icon($i->configured() ? 'check' : 'dot') ?></span><span><strong><?= e($i->name()) ?></strong> <span class="small muted"><?= $i->configured() ? 'configured' : 'not configured (optional)' ?></span></span></li><?php endforeach; ?>
        </ul></div></section>
    </div>
</div>
