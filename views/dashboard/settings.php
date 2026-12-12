<?php
use OviLink\Services\Domains;
$title = 'Settings · ' . $profile['title'];
$pid = (int) $profile['id'];
?>
<div class="page-head">
    <div><h1>Profile settings</h1><p>Custom domain, verification, data and danger zone for <?= e($profile['title']) ?>. Design and SEO live in the <a href="<?= e(path('dashboard/p/' . $pid . '?tab=page')) ?>">editor</a>.</p></div>
</div>
<div class="stack">
<section class="card" id="domains">
    <div class="card__head"><div><h2>Custom domain</h2><p>Show this profile on your own domain, e.g. <code>links.yourname.com</code>.</p></div></div>
    <div class="card__body stack">
        <?php foreach ($domains as $d): ?>
        <div class="card" id="domain-<?= (int) $d['id'] ?>" style="box-shadow:none">
            <div class="card__body stack-sm">
                <div class="row row--between">
                    <strong class="row"><?= icon('globe') ?><?= e($d['hostname']) ?></strong>
                    <?= $d['status'] === 'verified' ? '<span class="pill pill--ok">' . icon('check') . 'Verified</span>' : ($d['status'] === 'failed' ? '<span class="pill pill--danger">Verification lost</span>' : '<span class="pill pill--warn">Waiting for DNS</span>') ?>
                </div>
                <?php if ($d['status'] !== 'verified'): ?>
                <p class="small muted">Add these records at your DNS provider, then press <strong>Verify</strong>.</p>
                <div class="dns">
                    <div class="dns-row"><span class="subtle">TXT</span><div class="copyable"><code><?= e(Domains::recordName($d['hostname'])) ?></code><button type="button" class="btn btn--ghost btn--icon btn--sm" data-copy="<?= e(Domains::recordName($d['hostname'])) ?>" aria-label="Copy record name"><?= icon('copy') ?></button></div>
                        <span class="subtle">value</span><div class="copyable"><code><?= e(Domains::recordValue($d['token'])) ?></code><button type="button" class="btn btn--ghost btn--icon btn--sm" data-copy="<?= e(Domains::recordValue($d['token'])) ?>" aria-label="Copy record value"><?= icon('copy') ?></button></div></div>
                    <div class="dns-row"><span class="subtle">CNAME</span><div class="copyable"><code><?= e($d['hostname']) ?> → <?= e($appHost) ?></code></div></div>
                </div>
                <?php if ($d['last_error']): ?><p class="error"><?= e($d['last_error']) ?> Last checked <?= e(human_ago($d['last_checked_at'])) ?>.</p><?php endif; ?>
                <?php else: ?>
                <p class="small muted">Verified <?= e(human_ago($d['verified_at'])) ?>. Point the domain at this server (CNAME to <code><?= e($appHost) ?></code> or your server’s IP) and make sure it has an HTTPS certificate — see the deployment guide.</p>
                <?php endif; ?>
                <div class="row">
                    <form method="post" action="<?= e(path("dashboard/p/$pid/domains/{$d['id']}/verify")) ?>"><?= csrf_field() ?><button class="btn btn--sm" type="submit"><?= icon('check') ?><?= $d['status'] === 'verified' ? 'Re-check' : 'Verify' ?></button></form>
                    <form method="post" action="<?= e(path("dashboard/p/$pid/domains/{$d['id']}/delete")) ?>"><?= csrf_field() ?><button class="btn btn--sm btn--danger" type="submit" data-confirm="Disconnect <?= e($d['hostname']) ?>? Visitors to that domain will see an error."><?= icon('trash') ?>Remove</button></form>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
        <?php if ($canAddDomain): ?>
        <form method="post" action="<?= e(path("dashboard/p/$pid/domains")) ?>" class="row">
            <?= csrf_field() ?>
            <label class="sr-only" for="hostname">Domain</label>
            <input class="input grow" id="hostname" name="hostname" placeholder="links.example.com" required maxlength="253" autocapitalize="off" spellcheck="false" style="max-width:360px">
            <button class="btn btn--primary" type="submit"><?= icon('plus') ?>Add domain</button>
        </form>
        <?php else: ?><p class="muted small">Your plan doesn’t include more custom domains.</p><?php endif; ?>
    </div>
</section>

<section class="card" id="verification">
    <div class="card__head"><div><h2 class="row"><?= icon('badge') ?>Verification badge</h2><p>A badge tells visitors this page really belongs to who it says.</p></div>
        <?= $profile['verified_at'] ? '<span class="pill pill--ok">' . icon('check') . 'Verified (' . e($profile['verified_kind']) . ')</span>' : '' ?></div>
    <div class="card__body stack">
        <?php if ($profile['verified_at']): ?>
            <p class="muted"><?= $profile['verified_kind'] === 'domain' ? 'Verified automatically because this profile has a verified custom domain.' : 'Approved by an administrator. Changing the page name or URL removes the badge, so verified pages can’t be renamed into impersonations.' ?></p>
        <?php else: ?>
            <p class="muted small"><strong>Fastest route:</strong> connect and verify a custom domain above — the badge appears automatically. <strong>Or</strong> meet every requirement below and ask an administrator to review.</p>
            <ul class="checklist">
                <?php foreach ($checks as $c): ?>
                <li class="<?= $c['ok'] ? 'ok' : 'no' ?>"><span class="tick"><?= icon($c['ok'] ? 'check' : 'x') ?></span><span><strong><?= e($c['label']) ?></strong><br><span class="small muted"><?= e($c['detail']) ?></span></span></li>
                <?php endforeach; ?>
            </ul>
            <?php if ($pendingRequest): ?>
                <p class="pill pill--warn" style="height:auto;padding:8px 12px">Request sent <?= e(human_ago($pendingRequest['created_at'])) ?> — waiting for review.</p>
            <?php elseif ($eligible): ?>
                <form method="post" action="<?= e(path("dashboard/p/$pid/verification")) ?>" class="stack-sm">
                    <?= csrf_field() ?>
                    <div class="field"><label for="evidence">Who are you, and how can we confirm it?</label>
                        <textarea class="textarea" id="evidence" name="evidence" required minlength="20" maxlength="1000" placeholder="e.g. I’m the author of… — my official site links to this page at https://…"></textarea>
                        <span class="help">Link to an official website or account that links back to this page.</span></div>
                    <div><button class="btn btn--primary" type="submit">Request verification</button></div>
                </form>
            <?php endif; ?>
            <?php if ($latestRequest && $latestRequest['status'] === 'rejected'): ?><p class="small muted">Last request was not approved<?= $latestRequest['admin_note'] ? ': ' . e($latestRequest['admin_note']) : '' ?>.</p><?php endif; ?>
        <?php endif; ?>
    </div>
</section>

<section class="card">
    <div class="card__head"><div><h2>Export</h2><p>Download this profile (blocks, design and images) as a portable JSON file you can import into any OviLink.</p></div></div>
    <div class="card__body"><a class="btn" href="<?= e(path("dashboard/p/$pid/export")) ?>"><?= icon('download') ?>Download export</a></div>
</section>

<section class="card card--danger">
    <div class="card__head"><div><h2>Delete profile</h2><p>Removes the page, its blocks, analytics, subscribers and domains. This can’t be undone.</p></div></div>
    <div class="card__body">
        <form method="post" action="<?= e(path("dashboard/p/$pid/delete")) ?>" class="row">
            <?= csrf_field() ?>
            <label class="sr-only" for="confirm">Type the profile URL to confirm</label>
            <input class="input" id="confirm" name="confirm" placeholder="Type “<?= e($profile['slug']) ?>” to confirm" required style="max-width:320px" autocomplete="off">
            <button class="btn btn--danger-solid" type="submit"><?= icon('trash') ?>Delete forever</button>
        </form>
    </div>
</section>
</div>
