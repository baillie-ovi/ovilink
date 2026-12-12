<?php $title = 'Audit log · Admin'; ?>
<div class="page-head"><div><h1>Audit log</h1><p>Administrative actions, newest first.</p></div></div>
<?php require __DIR__ . '/_nav.php'; ?>
<div class="table-wrap"><table class="table"><thead><tr><th>When</th><th>Who</th><th>Action</th><th>Target</th><th>Details</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td class="nowrap small"><?= e(gmdate('j M Y H:i', (int) $r['created_at'])) ?></td><td class="small"><?= e($r['email'] ?? 'system') ?></td><td><code><?= e($r['action']) ?></code></td><td class="small"><?= e($r['target'] ?? '') ?></td><td class="small subtle mono"><?= e(mb_strimwidth((string) $r['meta'], 0, 120, '…')) ?></td></tr><?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="5" class="muted">No entries yet.</td></tr><?php endif; ?>
</tbody></table></div>
