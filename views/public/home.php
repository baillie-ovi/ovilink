<?php
/** @var \OviLink\App $app @var string $siteName @var bool $canRegister */
use OviLink\Services\Themes;
$repo = \OviLink\Core\Env::get('PROJECT_URL', 'https://github.com/baillie-ovi/ovilink');
$themes = Themes::all();
$blockCount = count($app->blocks()->all());
$logged = $app->auth()->check();
$cta = $canRegister ? ['Create your page — free', path('register')] : ($logged ? ['Open dashboard', path('dashboard')] : ['Sign in', path('login')]);
$ex = fn (string $theme, string $p = 'maya', string $extra = '') => path('examples/' . $theme) . '?p=' . $p . $extra;
$title = '';
?>
<header class="mk-nav" data-nav>
    <a class="mk-brand" href="<?= e(path('/')) ?>"><?php require OVILINK_ROOT . '/views/partials/logo.php'; ?><span><?= e($siteName) ?></span></a>
    <nav class="mk-nav__links" id="mk-menu" aria-label="Main">
        <a href="#features">Features</a><a href="#themes">Themes</a><a href="#privacy">Privacy</a><a href="#open-source">Open source</a><a href="<?= e(path('docs/self-hosting')) ?>">Self-hosting</a>
        <a class="mk-nav__gh" href="<?= e($repo) ?>" rel="noopener"><svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="<?= e(\OviLink\Blocks\SocialIcons::path('github')) ?>"/></svg>GitHub</a>
    </nav>
    <div class="mk-nav__cta">
        <?php if ($logged): ?><a class="mk-btn mk-btn--solid" href="<?= e(path('dashboard')) ?>">Dashboard</a>
        <?php else: ?><a class="mk-btn mk-btn--ghost" href="<?= e(path('login')) ?>">Sign in</a><?php if ($canRegister): ?><a class="mk-btn mk-btn--solid" href="<?= e(path('register')) ?>">Get started</a><?php endif; ?><?php endif; ?>
        <button type="button" class="mk-burger" data-burger aria-expanded="false" aria-controls="mk-menu" aria-label="Menu"><span></span><span></span></button>
    </div>
</header>

<main id="main">
<section class="mk-hero">
    <div class="mk-hero__glow" aria-hidden="true"></div>
    <div class="mk-hero__copy">
        <a class="mk-pill" href="<?= e($repo) ?>" rel="noopener"><span class="mk-dot"></span> Free &amp; open source · MIT licence</a>
        <h1>One link.<br>Make it <em>yours</em>.</h1>
        <p class="mk-lead">A visual page builder, fourteen themes with real personality, your own domain and analytics that never track your visitors. Host it with us or on your own server — nothing is locked.</p>
        <div class="mk-actions">
            <a class="mk-btn mk-btn--solid mk-btn--lg" href="#try-demo">Try the demo</a>
            <a class="mk-btn mk-btn--outline mk-btn--lg" href="<?= e($cta[1]) ?>"><?= e($cta[0]) ?></a>
        </div>
        <ul class="mk-facts" aria-label="At a glance">
            <li><strong><?= count($themes) ?></strong> themes</li><li><strong><?= $blockCount ?></strong> block types</li><li><strong>0</strong> cookies on your page</li>
        </ul>
    </div>
    <div class="mk-hero__stage" id="try-demo" data-demo data-ex="<?= e(path('examples')) ?>">
        <div class="mk-phone mk-phone--lg"><iframe data-demo-frame title="Live example page" src="<?= e($ex('ovi')) ?>"></iframe></div>
        <div class="mk-demo__ctl">
            <div class="mk-seg" role="group" aria-label="Example page">
                <?php foreach (['maya' => 'Creator', 'cafe' => 'Business', 'band' => 'Musician'] as $k => $l): ?><button type="button" data-persona="<?= $k ?>" aria-pressed="<?= $k === 'maya' ? 'true' : 'false' ?>"><?= $l ?></button><?php endforeach; ?>
            </div>
            <div class="mk-swatches" role="group" aria-label="Theme">
                <?php foreach ($themes as $k => $t): ?><button type="button" data-theme="<?= e($k) ?>" aria-pressed="<?= $k === 'ovi' ? 'true' : 'false' ?>" aria-label="<?= e($t['name']) ?>" title="<?= e($t['name']) ?>" style="--a:<?= e($t['accent']) ?>;--b:<?= e($t['bg']) ?>"></button><?php endforeach; ?>
            </div>
            <p class="mk-demo__hint">That's the real renderer — pick a theme, scroll the phone.</p>
        </div>
    </div>
</section>

<?php if ($featuredExample): ?>
<section class="mk-sec mk-sec--alt" id="live-example">
    <div class="mk-sec__head">
        <span class="mk-eyebrow">In the wild</span>
        <h2><?= e($featuredExample['title']) ?></h2>
        <p>A real page built with OviLink.</p>
        <div class="mk-actions mk-actions--center">
            <a class="mk-btn mk-btn--outline" href="<?= e(path($featuredExample['slug'])) ?>">See the live page</a>
        </div>
    </div>
</section>
<?php endif; ?>

<section class="mk-sec" id="features">
    <div class="mk-sec__head"><span class="mk-eyebrow">Features</span><h2>A design tool, not a list of buttons.</h2><p>Everything you'd expect from a paid link-in-bio service — free, with nothing held back.</p></div>
    <div class="mk-bento">
        <article class="mk-card mk-card--wide mk-card--builder">
            <div><h3>Visual builder</h3><p>Drag to reorder, edit on the left, watch the phone update on the right. Every change saves automatically with a clear status, and you publish when you're ready.</p></div>
            <div class="mk-mock" aria-hidden="true"><div class="mk-mock__side"><i></i><i class="on"></i><i></i><i></i></div><div class="mk-mock__phone"><b></b><b class="a"></b><b></b></div></div>
        </article>
        <article class="mk-card"><h3>Layouts</h3><p>Stack, grid or bento — with per-block sizes.</p>
            <div class="mk-layouts" aria-hidden="true"><span class="s"><i></i><i></i><i></i></span><span class="g"><i></i><i></i><i></i><i></i></span><span class="b"><i></i><i></i><i></i><i></i></span></div></article>
        <article class="mk-card mk-card--bg"><h3>Living backgrounds</h3><p>Animated aurora, mesh, waves and stars — or your own image or video.</p></article>
        <article class="mk-card"><h3>Type &amp; style</h3><p>17 bundled fonts, upload your own, plus button, border, spacing and corner controls.</p></article>
        <article class="mk-card"><h3>Rich blocks</h3><p>Carousels, product cards with galleries, video, email sign-up, contact cards and more — plus a plugin API.</p></article>
        <article class="mk-card"><h3>Your domain</h3><p>Verified custom domains, QR codes and verified-profile badges you earn.</p></article>
        <article class="mk-card"><h3>Installable</h3><p>Add the dashboard to your phone's home screen as an app.</p></article>
        <article class="mk-card mk-card--full mk-card--stats">
            <div><h3>Analytics that respect people</h3><p>Views, clicks, referrers and devices — no cookies, no IP addresses, no fingerprinting.</p></div>
            <svg class="mk-spark" viewBox="0 0 240 70" aria-hidden="true"><defs><linearGradient id="mkg" x1="0" x2="0" y1="0" y2="1"><stop offset="0" stop-color="#8B7BFF" stop-opacity=".5"/><stop offset="1" stop-color="#8B7BFF" stop-opacity="0"/></linearGradient></defs><path d="M0 52 C20 48 30 30 52 34 S86 56 108 40 142 10 166 22 206 30 240 8 V70 H0Z" fill="url(#mkg)"/><path d="M0 52 C20 48 30 30 52 34 S86 56 108 40 142 10 166 22 206 30 240 8" fill="none" stroke="#8B7BFF" stroke-width="2.5" stroke-linecap="round"/></svg>
        </article>
    </div>
</section>

<section class="mk-sec mk-sec--alt" id="layouts">
    <div class="mk-sec__head"><span class="mk-eyebrow">Try it</span><h2>Change the whole feel in one tap.</h2><p>Layouts and animated backgrounds, live.</p></div>
    <div class="mk-try" data-try data-ex="<?= e(path('examples')) ?>">
        <div class="mk-try__ctl">
            <div class="mk-group"><span>Layout</span><div class="mk-seg" role="group" aria-label="Layout"><?php foreach (Themes::LAYOUTS as $k => $l): ?><button type="button" data-k="layout" data-v="<?= $k ?>" aria-pressed="<?= $k === 'bento' ? 'true' : 'false' ?>"><?= e($l) ?></button><?php endforeach; ?></div></div>
            <div class="mk-group"><span>Background</span><div class="mk-seg mk-seg--wrap" role="group" aria-label="Background"><button type="button" data-k="bg_anim" data-v="" aria-pressed="true">Theme</button><?php foreach (['aurora' => 'Aurora', 'mesh' => 'Mesh', 'waves' => 'Waves', 'stars' => 'Stars'] as $k => $l): ?><button type="button" data-k="bg_anim" data-v="<?= $k ?>" aria-pressed="false"><?= $l ?></button><?php endforeach; ?></div></div>
            <div class="mk-group"><span>Links</span><div class="mk-seg mk-seg--wrap" role="group" aria-label="Link animation"><?php foreach (['none' => 'Still', 'shine' => 'Shine', 'float' => 'Float', 'glow' => 'Glow'] as $k => $l): ?><button type="button" data-k="link_anim" data-v="<?= $k ?>" aria-pressed="<?= $k === 'none' ? 'true' : 'false' ?>"><?= $l ?></button><?php endforeach; ?></div></div>
            <div class="mk-group"><span>Theme</span><div class="mk-swatches" role="group" aria-label="Theme"><?php foreach (['dusk', 'signal', 'grove', 'ovi', 'paper'] as $k): $t = $themes[$k] ?? null; if (!$t) continue; ?><button type="button" data-k="theme" data-v="<?= e($k) ?>" aria-pressed="<?= $k === 'dusk' ? 'true' : 'false' ?>" aria-label="<?= e($t['name']) ?>" title="<?= e($t['name']) ?>" style="--a:<?= e($t['accent']) ?>;--b:<?= e($t['bg']) ?>"></button><?php endforeach; ?></div></div>
        </div>
        <div class="mk-phone mk-phone--lg"><iframe data-try-frame title="Layout and background example" loading="lazy" src="<?= e($ex('dusk', 'band', '&layout=bento')) ?>"></iframe></div>
    </div>
</section>

<section class="mk-sec" id="themes">
    <div class="mk-sec__head"><span class="mk-eyebrow">Themes</span><h2>Fourteen themes. Each one a point of view.</h2><p>These are live pages, not screenshots — rendered by the same engine your page uses.</p></div>
    <div class="mk-rail" tabindex="0" aria-label="Theme gallery, scrolls sideways">
        <?php foreach ($themes as $k => $t): ?>
            <figure class="mk-theme">
                <div class="mk-phone mk-phone--sm"><iframe tabindex="-1" loading="lazy" title="<?= e($t['name']) ?> theme preview" src="<?= e($ex($k, ['maya', 'cafe', 'band'][array_search($k, array_keys($themes), true) % 3], '&mini=1')) ?>"></iframe></div>
                <figcaption><strong><?= e($t['name']) ?></strong><span><?= e($t['tagline']) ?></span></figcaption>
            </figure>
        <?php endforeach; ?>
    </div>
</section>

<section class="mk-sec mk-sec--alt" id="privacy">
    <div class="mk-sec__head"><span class="mk-eyebrow">Privacy</span><h2>Honest numbers. No surveillance.</h2><p>Your audience isn't a data source. OviLink was built so there's nothing to leak.</p></div>
    <div class="mk-two">
        <div class="mk-list mk-list--no"><h3>What we never store</h3><ul><li>IP addresses or user-agent strings</li><li>Cookies or local storage on your page</li><li>Fingerprints, ad IDs or tracking pixels</li><li>Third-party scripts — fonts and icons are self-hosted</li></ul></div>
        <div class="mk-list mk-list--yes"><h3>What you still get</h3><ul><li>Views, clicks and click-through rate</li><li>Referrers, device and browser types</li><li>Optional country, only from your own proxy header</li><li>CSV export — and Do Not Track is respected</li></ul></div>
    </div>
</section>

<section class="mk-sec" id="open-source">
    <div class="mk-sec__head"><span class="mk-eyebrow">Open source</span><h2>Yours to run. Yours to change.</h2><p>MIT licensed. No paywalled features, no usage caps, no phoning home. Plain PHP with no Composer dependencies runs on the cheapest shared hosting; SQLite works out of the box, PostgreSQL and MySQL are supported, Docker is optional.</p></div>
    <div class="mk-code" data-copy-wrap>
        <div class="mk-code__bar"><span>Terminal</span><button type="button" data-copy="git clone <?= e($repo) ?>.git ovilink &amp;&amp; cd ovilink &amp;&amp; php bin/ovilink serve">Copy</button></div>
        <pre><code>git clone <?= e($repo) ?>.git ovilink
cd ovilink
php bin/ovilink serve        <span class="c"># open the printed address and follow the installer</span></code></pre>
    </div>
    <div class="mk-cols3">
        <a class="mk-card mk-card--link" href="<?= e(path('docs/self-hosting')) ?>"><h3>Self-hosting guide</h3><p>cPanel, VPS with Nginx/Caddy, or Docker. Requirements, cron, backups and updates.</p><span>Read the guide →</span></a>
        <a class="mk-card mk-card--link" href="<?= e($repo) ?>" rel="noopener"><h3>GitHub</h3><p>Source, issues, discussions, releases and contribution guidelines.</p><span>View repository →</span></a>
        <a class="mk-card mk-card--link" href="<?= e(path('docs/api')) ?>"><h3>REST API &amp; plugins</h3><p>Documented OpenAPI, webhooks, and a block plugin system for your own content types.</p><span>Open API docs →</span></a>
    </div>
</section>

<section class="mk-final">
    <h2>Make a page you're proud to link to.</h2>
    <div class="mk-actions mk-actions--center">
        <a class="mk-btn mk-btn--solid mk-btn--lg" href="<?= e($cta[1]) ?>"><?= e($cta[0]) ?></a>
        <a class="mk-btn mk-btn--outline mk-btn--lg" href="<?= e($repo) ?>" rel="noopener">Star on GitHub</a>
    </div>
    <p class="mk-pwa" data-pwa-ios hidden>On iPhone: tap Share → “Add to Home Screen” to install.</p>
</section>
</main>

<footer class="mk-foot">
    <div><a class="mk-brand" href="<?= e(path('/')) ?>"><?php require OVILINK_ROOT . '/views/partials/logo.php'; ?><span><?= e($siteName) ?></span></a><p>An Ovi project. Open source under the MIT licence.</p></div>
    <nav aria-label="Footer"><a href="<?= e($repo) ?>" rel="noopener">GitHub</a><a href="<?= e(path('docs/self-hosting')) ?>">Self-hosting</a><a href="<?= e(path('docs/api')) ?>">API</a><a href="<?= e($repo) ?>/blob/main/SECURITY.md" rel="noopener">Security</a><a href="<?= e($repo) ?>/blob/main/LICENSE" rel="noopener">Licence</a><a href="<?= e(path('login')) ?>">Sign in</a></nav>
</footer>
