<?php
/** @var \OviLink\App $app @var string $content */
$siteName = $app->settings()->get('site_name', 'OviLink');
$desc = 'OviLink is a free, open-source link-in-bio platform: a visual page builder, 14 live themes, your own domain and privacy-first analytics. Self-host it anywhere PHP runs.';
$canonical = rtrim(url('/'), '/') . '/';
?><!doctype html>
<html lang="en" data-base="<?= e(base_path()) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e(($title ?? '') !== '' ? $title . ' · ' . $siteName : $siteName . ' — the open-source link-in-bio platform') ?></title>
<meta name="description" content="<?= e($desc) ?>">
<link rel="canonical" href="<?= e($canonical) ?>">
<meta property="og:type" content="website"><meta property="og:title" content="<?= e($siteName) ?> — open-source link in bio"><meta property="og:description" content="<?= e($desc) ?>"><meta property="og:url" content="<?= e($canonical) ?>">
<meta name="twitter:card" content="summary">
<meta name="theme-color" content="#0A0B12">
<link rel="icon" href="<?= e(asset('img/favicon.svg')) ?>" type="image/svg+xml">
<link rel="manifest" href="<?= e(path('manifest.webmanifest')) ?>">
<link rel="apple-touch-icon" href="<?= e(asset('img/apple-touch-icon.png')) ?>">
<link rel="preload" href="<?= e(asset('fonts/instrument-sans-latin-600-normal.woff2')) ?>" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= e(asset('css/marketing.css')) ?>">
</head>
<body class="mk">
<a class="mk-skip" href="#main">Skip to content</a>
<?= $content ?>
<script src="<?= e(asset('js/marketing.js')) ?>" defer></script>
</body>
</html>
