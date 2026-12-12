<?php $title = 'Profiles · Admin'; ?>
<div class="page-head"><div><h1>Profiles</h1></div>
<form class="row" method="get" action="<?= e(path('admin/profiles')) ?>"><label class="sr-only" for="q">Search</label><input class="input" id="q" name="q" value="<?= e($q) ?>" placeholder="Search URL, name or owner" style="width:260px"><button class="btn" type="submit"><?= icon('search') ?>Search</button></form></div>
<?php require __DIR__ . '/_nav.php'; ?>
<div class="table-wrap"><table class="table">
<thead><tr><th>Profile</th><th>Owner</th><th>Status</th><th>Updated</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $p): ?>
<tr>
    <td><a href="<?= e(url($p['slug'])) ?>" target="_blank" rel="noopener"><strong><?= e($p['title']) ?></strong></a><br><span class="small subtle">/<?= e($p['slug']) ?></span></td>
    <td class="small"><?= e($p['owner_name']) ?><br><span class="subtle"><?= e($p['email']) ?></span></td>
    <td><div class="row"><?= $p['is_published'] ? '<span class="pill pill--ok">Live</span>' : '<span class="pill">Hidden</span>' ?><?= $p['verified_at'] ? '<span class="pill pill--accent">Verified</span>' : '' ?><?= $p['open_reports'] ? '<span class="pill pill--danger">' . (int) $p['open_reports'] . ' reports</span>' : '' ?></div></td>
    <td class="small nowrap"><?= e(human_ago((int) $p['updated_at'])) ?></td>
    <td><form method="post" action="<?= e(path('admin/profiles/' . $p['id'])) ?>" class="row" style="flex-wrap:nowrap"><?= csrf_field() ?>
        <button class="btn btn--sm" name="action" value="<?= $p['is_published'] ? 'unpublish' : 'publish' ?>" type="submit"><?= $p['is_published'] ? 'Unpublish' : 'Publish' ?></button>
        <button class="btn btn--sm" name="action" value="<?= $p['verified_at'] ? 'unverify' : 'verify' ?>" type="submit"><?= $p['verified_at'] ? 'Remove badge' : 'Verify' ?></button>
        <button class="btn btn--sm btn--danger" name="action" value="delete" type="submit" data-confirm="Delete /<?= e($p['slug']) ?> permanently?" aria-label="Delete"><?= icon('trash') ?></button>
    </form></td>
</tr>
<?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="5" class="muted">No profiles found.</td></tr><?php endif; ?>
</tbody></table></div>
