<?php $title = 'Users · Admin'; ?>
<div class="page-head"><div><h1>Users</h1></div>
<form class="row" method="get" action="<?= e(path('admin/users')) ?>"><label class="sr-only" for="q">Search</label><input class="input" id="q" name="q" value="<?= e($q) ?>" placeholder="Search name or email" style="width:260px"><button class="btn" type="submit"><?= icon('search') ?>Search</button></form></div>
<?php require __DIR__ . '/_nav.php'; ?>
<div class="table-wrap"><table class="table">
<thead><tr><th>User</th><th>Profiles</th><th>Joined</th><th>Role</th><th>Status</th><th>Plan</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $u): $self = (int) $u['id'] === (int) $me['id']; ?>
<tr>
    <td><strong><?= e($u['name']) ?></strong><br><span class="small subtle"><?= e($u['email']) ?></span></td>
    <td class="num"><?= (int) $u['profiles_count'] ?></td>
    <td class="nowrap small"><?= e(human_date((int) $u['created_at'])) ?></td>
    <td colspan="3">
        <form method="post" action="<?= e(path('admin/users/' . $u['id'])) ?>" class="row" style="flex-wrap:nowrap"><?= csrf_field() ?>
            <select class="select" name="role" aria-label="Role" <?= $self ? 'disabled' : '' ?> style="min-width:96px"><option value="user" <?= $u['role'] === 'user' ? 'selected' : '' ?>>User</option><option value="admin" <?= $u['role'] === 'admin' ? 'selected' : '' ?>>Admin</option></select>
            <select class="select" name="status" aria-label="Status" <?= $self ? 'disabled' : '' ?> style="min-width:118px"><option value="active" <?= $u['status'] === 'active' ? 'selected' : '' ?>>Active</option><option value="suspended" <?= $u['status'] === 'suspended' ? 'selected' : '' ?>>Suspended</option></select>
            <select class="select" name="plan" aria-label="Plan" style="min-width:140px"><?php foreach ($plans as $k => $pl): ?><option value="<?= e($k) ?>" <?= $u['plan'] === $k ? 'selected' : '' ?>><?= e($pl['label']) ?></option><?php endforeach; ?></select>
            <button class="btn btn--sm" type="submit">Save</button>
        </form>
    </td>
    <td class="num"><?php if (!$self): ?><form method="post" action="<?= e(path('admin/users/' . $u['id'] . '/delete')) ?>"><?= csrf_field() ?><button class="btn btn--sm btn--danger" type="submit" data-confirm="Delete <?= e($u['email']) ?> and all their profiles?" aria-label="Delete <?= e($u['email']) ?>"><?= icon('trash') ?></button></form><?php endif; ?></td>
</tr>
<?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="7" class="muted">No users found.</td></tr><?php endif; ?>
</tbody></table></div>
<div class="row" style="margin-top:12px"><?php if ($page > 1): ?><a class="btn btn--sm" href="?q=<?= e(rawurlencode($q)) ?>&amp;page=<?= $page - 1 ?>">Previous</a><?php endif; ?><?php if (count($rows) === 50): ?><a class="btn btn--sm" href="?q=<?= e(rawurlencode($q)) ?>&amp;page=<?= $page + 1 ?>">Next</a><?php endif; ?></div>
