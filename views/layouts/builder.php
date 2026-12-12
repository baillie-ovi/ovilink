<!doctype html>
<html lang="en" data-base="<?= e(base_path()) ?>">
<head><?php require OVILINK_ROOT . '/views/partials/head.php'; ?></head>
<body class="ui ui--builder">
<?= $content ?>
<div class="toasts" aria-live="polite"><?php require OVILINK_ROOT . '/views/partials/flash.php'; ?></div>
<script src="<?= e(asset('js/vendor/sortable.min.js')) ?>" defer></script>
<script src="<?= e(asset('js/vendor/qrcode.js')) ?>" defer></script>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
<script src="<?= e(asset('js/builder.js')) ?>" defer></script>
</body>
</html>
