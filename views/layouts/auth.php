<!doctype html>
<html lang="en" data-base="<?= e(base_path()) ?>">
<head><?php require OVILINK_ROOT . '/views/partials/head.php'; ?></head>
<body class="ui ui--auth">
<main id="main" class="auth">
    <div class="auth__panel">
        <a class="brand" href="<?= e(path('/')) ?>"><?php require OVILINK_ROOT . '/views/partials/logo.php'; ?><span><?= e($app->settings()->get('site_name')) ?></span></a>
        <?= $content ?>
    </div>
    <div class="auth__art" aria-hidden="true">
        <div class="auth__phone">
            <div class="auth__avatar"></div>
            <div class="auth__line w60"></div><div class="auth__line w40"></div>
            <div class="auth__btn"></div><div class="auth__btn"></div><div class="auth__btn is-accent"></div><div class="auth__btn"></div>
        </div>
    </div>
</main>
<div class="toasts" aria-live="polite"><?php require OVILINK_ROOT . '/views/partials/flash.php'; ?></div>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
</body>
</html>
