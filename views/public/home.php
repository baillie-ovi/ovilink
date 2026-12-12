<?php $title = ''; ?>
<div class="home">
    <nav class="home__nav">
        <a class="brand" href="<?= e(path('/')) ?>"><?php require OVILINK_ROOT . '/views/partials/logo.php'; ?><span><?= e($siteName) ?></span></a>
        <div class="row">
            <?php if ($app->auth()->check()): ?><a class="btn btn--primary" href="<?= e(path('dashboard')) ?>">Dashboard</a>
            <?php else: ?><a class="btn btn--ghost" href="<?= e(path('login')) ?>">Sign in</a><?php if ($canRegister): ?><a class="btn btn--primary" href="<?= e(path('register')) ?>">Get started</a><?php endif; ?><?php endif; ?>
        </div>
    </nav>
    <section class="home__hero">
        <div>
            <h1><?= e($tagline) ?> <em>Beautifully.</em></h1>
            <p>Build a fast, accessible link-in-bio page with a drag-and-drop editor, fourteen distinct themes, your own domain and analytics that respect your visitors.</p>
            <div class="row">
                <?php if ($canRegister): ?><a class="btn btn--primary btn--lg" href="<?= e(path('register')) ?>">Create your page — free</a><?php endif; ?>
                <a class="btn btn--lg" href="<?= e(\OviLink\Core\Env::get('PROJECT_URL', 'https://github.com/baillie-ovi/ovilink')) ?>" rel="noopener">Self-host it</a>
            </div>
            <?php if ($profileCount > 0): ?><p class="small subtle" style="margin-top:14px"><?= number_format($profileCount) ?> page<?= $profileCount === 1 ? '' : 's' ?> live on this server.</p><?php endif; ?>
        </div>
        <div class="home__art" aria-hidden="true"><div class="auth__art" style="width:100%;height:560px;border-radius:28px"><div class="auth__phone"><div class="auth__avatar"></div><div class="auth__line w60"></div><div class="auth__line w40"></div><div class="auth__btn is-accent"></div><div class="auth__btn"></div><div class="auth__btn"></div><div class="auth__btn"></div></div></div></div>
    </section>
    <section class="home__points">
        <div><?= icon('palette') ?><h3>Designed, not templated</h3><p>Fourteen themes with real personality, plus full control of colour, type and layout — no code.</p></div>
        <div><?= icon('lock') ?><h3>Private by default</h3><p>No cookies on your page, no IP addresses stored, no tracking pixels. Just honest numbers.</p></div>
        <div><?= icon('globe') ?><h3>Yours to own</h3><p>Open source under the MIT licence. Use your own domain, export everything, host it anywhere PHP runs.</p></div>
    </section>
</div>
