<?php
use OviLink\Services\Hooks;
$title = 'Account';
?>
<div class="page-head"><div><h1>Account</h1><p>Your details, security, API access and integrations.</p></div>
    <a class="btn" href="<?= e(path('dashboard/account/export')) ?>"><?= icon('download') ?>Download my data</a></div>
<div class="stack">
<section class="card">
    <div class="card__head"><div><h2>Profile</h2></div><?php if ($entitlementsOn): ?><span class="pill pill--accent"><?= e($plan['label']) ?> plan</span><?php endif; ?></div>
    <form method="post" action="<?= e(path('dashboard/account')) ?>">
        <?= csrf_field() ?>
        <div class="card__body grid-2">
            <div class="field"><label for="name">Name</label><input class="input" id="name" name="name" value="<?= e($user['name']) ?>" required maxlength="120" autocomplete="name"></div>
            <div class="field"><label for="email">Email</label><input class="input" id="email" type="email" name="email" value="<?= e($user['email']) ?>" required autocomplete="email">
                <span class="help"><?= $user['email_verified_at'] ? 'Confirmed' : 'Not confirmed' ?><?php if (!$user['email_verified_at'] && $mailConfigured): ?> · <button class="btn btn--ghost btn--sm" type="submit" form="verify-mail">Send confirmation</button><?php endif; ?></span></div>
            <div class="field"><label for="cp">Current password <span class="subtle">(only to change email)</span></label><input class="input" id="cp" type="password" name="current_password" autocomplete="current-password"></div>
            <div class="field"><span class="label">Storage used</span><p class="muted"><?= round($usedBytes / 1048576, 1) ?> MB of images</p></div>
        </div>
        <div class="card__foot"><button class="btn btn--primary" type="submit">Save</button></div>
    </form>
    <form id="verify-mail" method="post" action="<?= e(path('dashboard/account/verify-email')) ?>"><?= csrf_field() ?></form>
</section>

<section class="card">
    <div class="card__head"><div><h2>Password</h2><p>Changing it signs out your other devices (<?= (int) $sessions ?> active session<?= $sessions === 1 ? '' : 's' ?>).</p></div></div>
    <form method="post" action="<?= e(path('dashboard/account/password')) ?>">
        <?= csrf_field() ?>
        <div class="card__body grid-2">
            <div class="field"><label for="cur">Current password</label><input class="input" id="cur" type="password" name="current_password" required autocomplete="current-password"></div>
            <div class="field"><label for="new">New password</label><input class="input" id="new" type="password" name="password" required minlength="10" autocomplete="new-password"><span class="help">At least 10 characters. A passphrase works well.</span></div>
        </div>
        <div class="card__foot"><button class="btn btn--primary" type="submit">Change password</button></div>
    </form>
</section>

<section class="card" id="api">
    <div class="card__head"><div><h2 class="row"><?= icon('key') ?>API tokens</h2><p>Use the <a href="<?= e(path('docs/api')) ?>">REST API</a> from scripts and other apps. Tokens act as you — keep them secret.</p></div></div>
    <div class="card__body stack">
        <?php if ($newToken): ?>
        <div class="secret-box" role="status"><?= icon('check') ?><code><?= e($newToken) ?></code><button type="button" class="btn btn--sm" data-copy="<?= e($newToken) ?>">Copy</button></div>
        <p class="small muted">This is the only time the token is shown.</p>
        <?php endif; ?>
        <?php if ($tokens): ?>
        <div class="table-wrap"><table class="table"><thead><tr><th>Name</th><th>Token</th><th>Last used</th><th></th></tr></thead><tbody>
        <?php foreach ($tokens as $t): ?>
            <tr><td><?= e($t['name']) ?></td><td><code><?= e($t['prefix']) ?>…</code></td><td><?= e(human_ago($t['last_used_at'])) ?></td>
            <td class="num"><form method="post" action="<?= e(path('dashboard/account/tokens/' . $t['id'] . '/delete')) ?>"><?= csrf_field() ?><button class="btn btn--sm btn--danger" type="submit" data-confirm="Revoke “<?= e($t['name']) ?>”? Apps using it will stop working.">Revoke</button></form></td></tr>
        <?php endforeach; ?></tbody></table></div>
        <?php endif; ?>
        <form method="post" action="<?= e(path('dashboard/account/tokens')) ?>" class="row"><?= csrf_field() ?>
            <label class="sr-only" for="tname">Token name</label><input class="input" id="tname" name="name" placeholder="e.g. Zapier" maxlength="80" style="max-width:280px">
            <button class="btn" type="submit"><?= icon('plus') ?>Create token</button></form>
    </div>
</section>

<section class="card" id="webhooks">
    <div class="card__head"><div><h2 class="row"><?= icon('webhook') ?>Webhooks</h2><p>Get a signed POST when things happen. Verify <code>X-OviLink-Signature</code> = HMAC-SHA256 of <code>timestamp.body</code>.</p></div></div>
    <div class="card__body stack">
        <?php foreach ($webhooks as $w): ?>
        <div class="dns stack-sm">
            <div class="row row--between"><strong class="mono" style="overflow-wrap:anywhere"><?= e($w['url']) ?></strong><span class="pill <?= $w['last_status'] >= 200 && $w['last_status'] < 300 ? 'pill--ok' : ($w['last_status'] ? 'pill--danger' : '') ?>"><?= $w['last_status'] ? 'Last: HTTP ' . (int) $w['last_status'] : 'Not sent yet' ?></span></div>
            <div class="small muted">Events: <?= e(str_replace(',', ', ', $w['events'])) ?></div>
            <div class="copyable small">Secret: <code><?= e($w['secret']) ?></code><button type="button" class="btn btn--ghost btn--icon btn--sm" data-copy="<?= e($w['secret']) ?>" aria-label="Copy secret"><?= icon('copy') ?></button></div>
            <div class="row">
                <form method="post" action="<?= e(path('dashboard/account/webhooks/' . $w['id'] . '/test')) ?>"><?= csrf_field() ?><button class="btn btn--sm" type="submit">Send test</button></form>
                <form method="post" action="<?= e(path('dashboard/account/webhooks/' . $w['id'] . '/delete')) ?>"><?= csrf_field() ?><button class="btn btn--sm btn--danger" type="submit" data-confirm="Delete this webhook?">Delete</button></form>
            </div>
        </div>
        <?php endforeach; ?>
        <form method="post" action="<?= e(path('dashboard/account/webhooks')) ?>" class="stack-sm"><?= csrf_field() ?>
            <div class="field"><label for="wurl">Endpoint URL</label><input class="input" id="wurl" name="url" type="url" placeholder="https://example.com/hooks/ovilink" required></div>
            <fieldset class="row" style="border:0;padding:0;margin:0"><legend class="label" style="margin-bottom:6px">Events</legend>
                <?php foreach (Hooks::EVENTS as $ev): ?><label class="check"><input type="checkbox" name="events[]" value="<?= e($ev) ?>" <?= in_array($ev, ['subscriber.created'], true) ? 'checked' : '' ?>><code><?= e($ev) ?></code></label><?php endforeach; ?>
            </fieldset>
            <div><button class="btn" type="submit"><?= icon('plus') ?>Add webhook</button></div>
        </form>
    </div>
</section>

<section class="card">
    <div class="card__head"><div><h2>Ovi integrations</h2><p>Optional connections to other Ovi products. OviLink works fully without them; an administrator enables them in the server configuration.</p></div></div>
    <div class="card__body"><ul class="checklist">
        <?php foreach ($integrations as $i): ?><li class="<?= $i->configured() ? 'ok' : 'no' ?>"><span class="tick"><?= icon($i->configured() ? 'check' : 'dot') ?></span><span><strong><?= e($i->name()) ?></strong> <span class="pill"><?= $i->configured() ? 'Connected' : 'Not configured' ?></span><br><span class="small muted"><?= e($i->description()) ?></span></span></li><?php endforeach; ?>
    </ul></div>
</section>

<section class="card card--danger">
    <div class="card__head"><div><h2>Delete account</h2><p>Deletes your account, every profile, image, subscriber list and statistic. This can’t be undone.</p></div></div>
    <form method="post" action="<?= e(path('dashboard/account/delete')) ?>" class="card__body row"><?= csrf_field() ?>
        <label class="sr-only" for="delpw">Password</label><input class="input" id="delpw" type="password" name="current_password" placeholder="Your password" required autocomplete="current-password" style="max-width:260px">
        <button class="btn btn--danger-solid" type="submit" data-confirm="Permanently delete your account and everything in it?">Delete my account</button>
    </form>
</section>
</div>
