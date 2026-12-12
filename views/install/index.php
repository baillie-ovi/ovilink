<?php $title = 'Install'; $allOk = !in_array(false, array_map(fn ($r) => $r[1] || str_contains($r[0], 'zip') || str_contains($r[0], 'Configuration'), $requirements), true); ?>
<main class="mini" id="main">
    <a class="brand" href="#"><?php require OVILINK_ROOT . '/views/partials/logo.php'; ?><span>OviLink</span></a>
    <h1>Set up OviLink</h1>
    <p class="muted" style="margin:6px 0 24px">One screen and you’re done. Everything here can be changed later.</p>
    <section class="card" style="margin-bottom:16px"><div class="card__head"><h2>Server check</h2></div><div class="card__body"><ul class="req">
        <?php foreach ($requirements as [$label, $ok, $detail]): ?><li><span class="<?= $ok ? 'ok' : 'bad' ?>"><?= icon($ok ? 'check' : 'x') ?></span><span><?= e($label) ?><?= $detail ? ' <span class="subtle">— ' . e($detail) . '</span>' : '' ?></span></li><?php endforeach; ?>
    </ul></div></section>
    <?php if (!$allOk): ?><p class="error">Fix the items marked above, then reload this page.</p><?php else: ?>
    <form method="post" action="<?= e(path('install')) ?>" class="stack">
        <?= csrf_field() ?>
        <section class="card"><div class="card__head"><h2>Site</h2></div><div class="card__body stack">
            <?php if ($needsToken): ?><div class="field"><label for="install_token">Install token</label><input class="input" id="install_token" name="install_token" required><span class="help">Set as INSTALL_TOKEN in your server environment.</span></div><?php endif; ?>
            <div class="grid-2">
                <div class="field"><label for="site_name">Site name</label><input class="input" id="site_name" name="site_name" value="OviLink" required maxlength="60"></div>
                <div class="field"><label for="app_url">Public address</label><input class="input" id="app_url" name="app_url" value="<?= e($appUrl) ?>" required><span class="help">Where people will reach this site, e.g. https://links.example.com</span></div>
            </div>
            <fieldset style="border:0;padding:0;margin:0" class="stack-sm"><legend class="label" style="margin-bottom:6px">Who is it for?</legend>
                <label class="check"><input type="radio" name="mode" value="single"><span><strong>Just me</strong> — a personal link page. Sign-ups are closed. Your profile lives at its own address; the home page stays the OviLink home page.</span></label>
                <label class="check"><input type="radio" name="mode" value="multi" checked><span><strong>Many people</strong> — anyone can create an account (you can close sign-ups any time).</span></label>
            </fieldset>
        </div></section>
        <section class="card"><div class="card__head"><div><h2>Database</h2><p>SQLite needs no setup and suits most sites. Use PostgreSQL or MySQL/MariaDB for larger installs.</p></div></div><div class="card__body stack">
            <div class="field"><label for="db_driver">Database</label><select class="select" id="db_driver" name="db_driver">
                <?php foreach ($drivers as $d): ?><option value="<?= e($d) ?>"><?= ['sqlite' => 'SQLite (recommended, zero setup)', 'pgsql' => 'PostgreSQL', 'mysql' => 'MySQL / MariaDB'][$d] ?></option><?php endforeach; ?>
            </select></div>
            <div class="grid-2" data-db-server>
                <div class="field"><label for="db_host">Host</label><input class="input" id="db_host" name="db_host" value="127.0.0.1"></div>
                <div class="field"><label for="db_port">Port</label><input class="input" id="db_port" name="db_port" inputmode="numeric" placeholder="5432 or 3306"></div>
                <div class="field"><label for="db_database">Database name</label><input class="input" id="db_database" name="db_database" value="ovilink"></div>
                <div class="field"><label for="db_username">Username</label><input class="input" id="db_username" name="db_username" autocomplete="off"></div>
                <div class="field"><label for="db_password">Password</label><input class="input" id="db_password" name="db_password" type="password" autocomplete="new-password"></div>
            </div>
            <p class="help">For SQLite the server fields are ignored; data is stored in <code>storage/database/</code>.</p>
        </div></section>
        <section class="card"><div class="card__head"><h2>Your administrator account</h2></div><div class="card__body grid-2">
            <div class="field"><label for="name">Name</label><input class="input" id="name" name="name" required maxlength="120" autocomplete="name"></div>
            <div class="field"><label for="email">Email</label><input class="input" id="email" type="email" name="email" required autocomplete="email"></div>
            <div class="field"><label for="password">Password</label><input class="input" id="password" type="password" name="password" required minlength="10" autocomplete="new-password"><span class="help">At least 10 characters.</span></div>
            <div class="field"><span class="label">Extras</span><label class="check"><input type="checkbox" name="demo" value="1"><span>Add four demonstration profiles to explore</span></label></div>
        </div></section>
        <div class="row row--end"><button class="btn btn--primary btn--lg" type="submit">Install OviLink <?= icon('arrow-right') ?></button></div>
    </form>
    <?php endif; ?>
</main>
