<?php $title = 'Settings · Admin'; ?>
<div class="page-head"><div><h1>Platform settings</h1></div></div>
<?php require __DIR__ . '/_nav.php'; ?>
<form method="post" action="<?= e(path('admin/settings')) ?>" class="stack"><?= csrf_field() ?>
<section class="card"><div class="card__head"><h2>General</h2></div><div class="card__body grid-2">
    <div class="field"><label for="site_name">Site name</label><input class="input" id="site_name" name="site_name" value="<?= e($s['site_name']) ?>" maxlength="60"></div>
    <div class="field"><label for="homepage_tagline">Home page headline</label><input class="input" id="homepage_tagline" name="homepage_tagline" value="<?= e($s['homepage_tagline']) ?>" maxlength="140"></div>
    <div class="field"><label for="default_theme">Default theme for new profiles</label><select class="select" id="default_theme" name="default_theme"><?php foreach ($themes as $k => $t): ?><option value="<?= e($k) ?>" <?= $s['default_theme'] === $k ? 'selected' : '' ?>><?= e($t['name']) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label for="abuse_contact">Abuse contact email</label><input class="input" id="abuse_contact" type="email" name="abuse_contact" value="<?= e($s['abuse_contact']) ?>"><span class="help">Shown on the public report form.</span></div>
</div></section>
<section class="card"><div class="card__head"><h2>Accounts</h2></div><div class="card__body stack">
    <div class="field"><label for="registration">New sign-ups</label><select class="select" id="registration" name="registration" style="max-width:320px"><option value="open" <?= $s['registration'] === 'open' ? 'selected' : '' ?>>Open — anyone can register</option><option value="closed" <?= $s['registration'] === 'closed' ? 'selected' : '' ?>>Closed — admins add users with the CLI</option></select></div>
    <label class="switch"><input type="checkbox" name="single_user" value="1" <?= $s['single_user'] === '1' ? 'checked' : '' ?>><span class="switch__track"></span><span><strong>Single-user mode</strong> — registration is disabled. The home page always stays the OviLink home page.</span></label>
    <div class="field"><label for="reserved_slugs">Extra reserved URLs</label><input class="input" id="reserved_slugs" name="reserved_slugs" value="<?= e($s['reserved_slugs']) ?>" placeholder="pricing, careers, brand"><span class="help">Comma-separated. System paths are always reserved.</span></div>
</div></section>
<section class="card"><div class="card__head"><h2>Analytics & verification</h2></div><div class="card__body grid-2">
    <div class="field"><label for="ar">Keep analytics for (days)</label><input class="input" id="ar" type="number" min="0" max="3650" name="analytics_retention_days" value="<?= e($s['analytics_retention_days']) ?>"><span class="help">0 keeps them forever. Daily aggregates only.</span></div>
    <div class="field"><label for="ch">Trusted country header</label><input class="input" id="ch" name="country_header" value="<?= e($s['country_header']) ?>" placeholder="CF-IPCountry"><span class="help">Only set this if a proxy you control adds it (e.g. Cloudflare). Leave empty to skip country stats.</span></div>
    <div class="field"><label for="vd">Verification: minimum account age (days)</label><input class="input" id="vd" type="number" min="0" max="365" name="verification_min_account_days" value="<?= e($s['verification_min_account_days']) ?>"></div>
    <div class="field"><label for="vl">Verification: minimum active links</label><input class="input" id="vl" type="number" min="0" max="50" name="verification_min_links" value="<?= e($s['verification_min_links']) ?>"></div>
</div></section>
<section class="card"><div class="card__head"><div><h2>Entitlements (managed hosting)</h2><p>Off by default. Self-hosted installs have no limits. Turn on only if you run OviLink as a service and want per-plan limits.</p></div></div><div class="card__body stack">
    <label class="switch"><input type="checkbox" name="entitlements_enabled" value="1" <?= $s['entitlements_enabled'] === '1' ? 'checked' : '' ?>><span class="switch__track"></span><span>Enforce plan limits</span></label>
    <div class="table-wrap"><table class="table"><thead><tr><th>Plan</th><th>Profiles</th><th>Blocks / profile</th><th>Domains</th><th>Storage</th><th>Branding off</th></tr></thead><tbody>
    <?php foreach ($plans as $k => $p): ?><tr><td><strong><?= e($p['label']) ?></strong> <code><?= e($k) ?></code></td><td><?= $p['profiles'] ?? '∞' ?></td><td><?= $p['blocks_per_profile'] ?? '∞' ?></td><td><?= $p['custom_domains'] ?? '∞' ?></td><td><?= isset($p['storage_mb']) ? $p['storage_mb'] . ' MB' : '∞' ?></td><td><?= !empty($p['remove_branding']) ? 'Yes' : 'No' ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
    <p class="help">Customise plans by copying <code>config/plans.example.php</code> to <code>config/plans.php</code>. No payment provider is included or required.</p>
</div></section>
<div class="row row--end"><button class="btn btn--primary btn--lg" type="submit">Save settings</button></div>
</form>
