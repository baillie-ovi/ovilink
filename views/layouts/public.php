<?php
/** @var array $profile @var array $theme @var array $meta */
$classes = ['ovl', 't-' . $theme['key'], 'btn-' . $theme['button'], 'align-' . $theme['align'], 'avatar-' . $theme['avatar'], 'mode-' . $theme['mode']];
if (!empty($theme['bg_cover'])) { $classes[] = 'has-bg-image'; }
if (!$theme['animations']) { $classes[] = 'no-motion'; }
if ($preview) { $classes[] = 'is-preview'; }
?><!doctype html>
<html lang="en" class="<?= e(implode(' ', $classes)) ?>" data-base="<?= e(base_path()) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e($meta['title']) ?></title>
<?php if ($meta['description'] !== ''): ?><meta name="description" content="<?= e($meta['description']) ?>"><?php endif; ?>
<?php if ($meta['noindex']): ?><meta name="robots" content="noindex, nofollow"><?php else: ?><link rel="canonical" href="<?= e($meta['canonical']) ?>"><?php endif; ?>
<meta name="theme-color" content="<?= e($theme['bg']) ?>">
<meta property="og:type" content="profile">
<meta property="og:title" content="<?= e($meta['title']) ?>">
<?php if ($meta['description'] !== ''): ?><meta property="og:description" content="<?= e($meta['description']) ?>"><?php endif; ?>
<meta property="og:url" content="<?= e($meta['canonical']) ?>">
<?php if ($meta['image']): ?><meta property="og:image" content="<?= e($meta['image']) ?>"><?php endif; ?>
<meta name="twitter:card" content="<?= $meta['image'] ? 'summary_large_image' : 'summary' ?>">
<meta name="twitter:title" content="<?= e($meta['title']) ?>">
<?php if ($meta['description'] !== ''): ?><meta name="twitter:description" content="<?= e($meta['description']) ?>"><?php endif; ?>
<link rel="icon" href="<?= e(media_url($profile['avatar']) ?? asset('img/favicon.svg')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/public.css')) ?>">
<?php foreach ($pluginStyles as $href): ?><link rel="stylesheet" href="<?= e($href) ?>"><?php endforeach; ?>
<style nonce="<?= e($nonce) ?>"><?= $fontCss ?>:root{<?= \OviLink\Services\Themes::cssVars($theme) ?>}</style>
<script type="application/ld+json" nonce="<?= e($nonce) ?>"><?= json_out(['@context' => 'https://schema.org', '@type' => 'ProfilePage', 'name' => $meta['title'], 'url' => $meta['canonical'], 'mainEntity' => array_filter(['@type' => 'Person', 'name' => $profile['title'], 'description' => $meta['description'] ?: null, 'image' => $meta['image']])]) ?></script>
</head>
<body>
<?= $content ?>
<script src="<?= e(asset('js/public.js')) ?>" defer></script>
<?php foreach ($pluginScripts as $src): ?><script src="<?= e($src) ?>" defer></script><?php endforeach; ?>
</body>
</html>
