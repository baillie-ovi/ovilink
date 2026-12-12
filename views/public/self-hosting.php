<?php
/** @var \OviLink\App $app @var string $siteName */
$repo = \OviLink\Core\Env::get('PROJECT_URL', 'https://github.com/baillie-ovi/ovilink');
$title = 'Self-hosting guide';
?>
<header class="mk-nav" data-nav>
    <a class="mk-brand" href="<?= e(path('/')) ?>"><?php require OVILINK_ROOT . '/views/partials/logo.php'; ?><span><?= e($siteName) ?></span></a>
    <nav class="mk-nav__links" id="mk-menu" aria-label="Main"><a href="<?= e(path('/')) ?>">Home</a><a href="<?= e(path('docs/api')) ?>">API</a><a class="mk-nav__gh" href="<?= e($repo) ?>" rel="noopener">GitHub</a></nav>
    <div class="mk-nav__cta"><a class="mk-btn mk-btn--ghost" href="<?= e(path('login')) ?>">Sign in</a><button type="button" class="mk-burger" data-burger aria-expanded="false" aria-controls="mk-menu" aria-label="Menu"><span></span><span></span></button></div>
</header>
<main id="main" class="mk-doc">
    <span class="mk-eyebrow">Documentation</span>
    <h1>Self-hosting <?= e($siteName) ?></h1>
    <p class="mk-lead">Everything is free and unrestricted when you run it yourself. You need PHP 8.2+, and nothing else — no Composer, no Node, no build step.</p>

    <h2 id="requirements">Requirements</h2>
    <ul><li>PHP 8.2 or newer with <code>pdo_sqlite</code> (or <code>pdo_pgsql</code> / <code>pdo_mysql</code>), <code>gd</code>, <code>mbstring</code>, <code>fileinfo</code></li><li>A web server that can point its document root at <code>public/</code> (Apache, LiteSpeed, Nginx, Caddy)</li><li>Writable <code>storage/</code> and project root (for <code>.env</code>)</li></ul>

    <h2 id="shared">Shared hosting (cPanel)</h2>
    <ol><li>Download the latest release from <a href="<?= e($repo) ?>/releases" rel="noopener">GitHub</a> and extract it to <code>~/ovilink</code>.</li><li>Set the domain's document root to <code>ovilink/public</code> (or upload everything to the web root — the bundled <code>.htaccess</code> protects private folders).</li><li>Open your domain. The installer appears — choose a database, create your admin account, done.</li><li>Optional: add the cron job <code>* * * * * php ~/ovilink/bin/ovilink cron</code>.</li></ol>

    <h2 id="vps">VPS (Nginx or Caddy)</h2>
    <div class="mk-code"><div class="mk-code__bar"><span>Shell</span></div><pre><code>git clone <?= e($repo) ?>.git /var/www/ovilink
cd /var/www/ovilink
php bin/ovilink install            # interactive
# Point Nginx/Caddy at /var/www/ovilink/public
# See examples/nginx.conf and examples/Caddyfile</code></pre></div>

    <h2 id="docker">Docker (optional)</h2>
    <div class="mk-code"><div class="mk-code__bar"><span>Shell</span></div><pre><code>docker compose up -d     # http://localhost:8080</code></pre></div>

    <h2 id="root">Important: what the root address shows</h2>
    <p>The root of your install (<code>/</code>) <strong>always</strong> shows the OviLink home page. Every profile has its own path, such as <code>/your-name</code>. To make a profile appear at the root of its <em>own</em> domain, connect and verify a custom domain from the profile's settings — that mapping is limited to that domain and can never affect the main site.</p>

    <h2 id="more">More</h2>
    <ul><li><a href="<?= e($repo) ?>/blob/main/docs/installation.md" rel="noopener">Full installation guide</a></li><li><a href="<?= e($repo) ?>/blob/main/docs/deployment.md" rel="noopener">Deployment, TLS for custom domains, cron, backups</a></li><li><a href="<?= e($repo) ?>/blob/main/docs/configuration.md" rel="noopener">Configuration reference</a></li><li><a href="<?= e($repo) ?>/blob/main/docs/security.md" rel="noopener">Security model</a></li></ul>
</main>
