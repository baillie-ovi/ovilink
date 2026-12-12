<?php
/** @var \OviLink\App $app */
$user = $app->auth()->user();
$current = $app->req->path;
$navProfile = $profile ?? null;
$is = fn (string $p, bool $exact = false) => $exact ? $current === $p : str_starts_with($current, $p);
?><!doctype html>
<html lang="en" data-base="<?= e(base_path()) ?>">
<head><?php require OVILINK_ROOT . '/views/partials/head.php'; ?></head>
<body class="ui">
<a class="skip" href="#main">Skip to content</a>
<div class="shell" data-shell>
    <aside class="side" id="side-nav" aria-label="Main">
        <a class="brand" href="<?= e(path('dashboard')) ?>"><?php require OVILINK_ROOT . '/views/partials/logo.php'; ?><span><?= e($app->settings()->get('site_name')) ?></span></a>
        <nav class="side__nav">
            <a href="<?= e(path('dashboard')) ?>" class="<?= $is('/dashboard', true) || $is('/dashboard/new') ? 'is-active' : '' ?>"><?= icon('layers') ?>Profiles</a>
            <?php if ($navProfile): ?>
            <div class="side__group">
                <span class="side__label" title="<?= e($navProfile['title']) ?>"><?= e($navProfile['title']) ?></span>
                <a href="<?= e(path('dashboard/p/' . $navProfile['id'])) ?>"><?= icon('pencil') ?>Editor</a>
                <a href="<?= e(path('dashboard/p/' . $navProfile['id'] . '/analytics')) ?>" class="<?= $is('/dashboard/p/' . $navProfile['id'] . '/analytics') ? 'is-active' : '' ?>"><?= icon('chart') ?>Analytics</a>
                <a href="<?= e(path('dashboard/p/' . $navProfile['id'] . '/audience')) ?>" class="<?= $is('/dashboard/p/' . $navProfile['id'] . '/audience') ? 'is-active' : '' ?>"><?= icon('inbox') ?>Audience</a>
                <a href="<?= e(path('dashboard/p/' . $navProfile['id'] . '/settings')) ?>" class="<?= $is('/dashboard/p/' . $navProfile['id'] . '/settings') ? 'is-active' : '' ?>"><?= icon('settings') ?>Settings</a>
            </div>
            <?php endif; ?>
            <a href="<?= e(path('dashboard/account')) ?>" class="<?= $is('/dashboard/account') ? 'is-active' : '' ?>"><?= icon('user') ?>Account</a>
            <?php if (($user['role'] ?? '') === 'admin'): ?>
            <a href="<?= e(path('admin')) ?>" class="<?= $is('/admin') ? 'is-active' : '' ?>"><?= icon('shield') ?>Admin</a>
            <?php endif; ?>
            <a href="<?= e(path('docs/api')) ?>"><?= icon('key') ?>API docs</a>
        </nav>
        <div class="side__foot">
            <button type="button" class="btn btn--ghost btn--sm" data-ui-theme aria-label="Toggle light or dark mode"><?= icon('sun', 'i i-sun') ?><?= icon('moon', 'i i-moon') ?><span>Theme</span></button>
            <form method="post" action="<?= e(path('logout')) ?>"><?= csrf_field() ?><button class="btn btn--ghost btn--sm" type="submit"><?= icon('logout') ?><span>Sign out</span></button></form>
        </div>
    </aside>
    <div class="side-scrim" data-nav-close></div>
    <div class="main">
        <header class="topbar">
            <button type="button" class="btn btn--icon topbar__menu" data-nav-open aria-controls="side-nav" aria-label="Open menu"><?= icon('menu') ?></button>
            <a class="brand brand--compact" href="<?= e(path('dashboard')) ?>"><?php require OVILINK_ROOT . '/views/partials/logo.php'; ?></a>
            <div class="topbar__title"><?= e($title ?? '') ?></div>
        </header>
        <main id="main" class="page" tabindex="-1"><?= $content ?></main>
    </div>
</div>
<div class="toasts" aria-live="polite"><?php require OVILINK_ROOT . '/views/partials/flash.php'; ?></div>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
</body>
</html>
