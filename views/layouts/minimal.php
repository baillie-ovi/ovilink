<!doctype html>
<html lang="en" data-base="<?= e(base_path()) ?>">
<head><?php require OVILINK_ROOT . '/views/partials/head.php'; ?></head>
<body class="ui ui--minimal">
<?= $content ?>
<div class="toasts" aria-live="polite"><?php if ($app->mode !== 'install' || true) { require OVILINK_ROOT . '/views/partials/flash.php'; } ?></div>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
</body>
</html>
