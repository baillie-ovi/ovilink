<?php
/** @var array $profile @var array $theme @var string[] $blocksHtml */
$avatar = !empty($isSample) ? $profile['avatar'] : media_url($profile['avatar']);
$initials = mb_strtoupper(implode('', array_map(fn ($w) => mb_substr($w, 0, 1), array_slice(preg_split('/\s+/', trim($profile['title'])) ?: [], 0, 2))));
?>
<div class="ovl-bg<?= !empty($theme['bg_anim']) ? ' bga bga--' . e($theme['bg_anim']) : '' ?>" aria-hidden="true"><?php if (!empty($theme['bg_anim'])): ?><i></i><i></i><i></i><?php endif; ?><?php if (!empty($theme['bg_video'])): ?><video class="ovl-bg__video" src="<?= e($theme['bg_video']) ?>" autoplay muted loop playsinline preload="metadata"></video><span class="ovl-bg__shade"></span><?php endif; ?></div>
<main class="ovl-page" id="main">
    <header class="ovl-head">
        <?php if ($theme['avatar'] !== 'hidden'): ?>
        <div class="ovl-avatar"><?php if ($avatar): ?><img src="<?= e($avatar) ?>" alt="" width="96" height="96"><?php else: ?><span><?= e($initials ?: '•') ?></span><?php endif; ?></div>
        <?php endif; ?>
        <h1 class="ovl-name"><?= e($profile['title']) ?><?php if ($profile['verified_at']): ?><span class="ovl-verified" title="<?= $profile['verified_kind'] === 'domain' ? 'Verified: this person controls their own domain' : 'Verified by the site administrators' ?>"><svg viewBox="0 0 24 24" role="img" aria-label="Verified"><path d="m12 2.5 2.4 1.8 3-.1.9 2.9 2.4 1.8-1 2.8 1 2.9-2.4 1.7-.9 2.9-3-.1L12 21l-2.4-1.8-3 .1-.9-2.9-2.4-1.7 1-2.9-1-2.8 2.4-1.8.9-2.9 3 .1z"/><path class="tick" d="m8.5 12 2.4 2.4 4.6-4.8"/></svg></span><?php endif; ?></h1>
        <?php if (trim((string) $profile['bio']) !== ''): ?><p class="ovl-bio"><?= nl2br(e($profile['bio']), false) ?></p><?php endif; ?>
    </header>
    <div class="ovl-blocks">
        <?php if (!$blocksHtml): ?><p class="ovl-empty"><?= $preview ? 'Add your first block in the editor — it will appear here.' : 'Nothing here yet.' ?></p><?php endif; ?>
        <?php foreach ($blocksHtml as $i => $html): ?>
            <?= str_replace('class="ovl-block ', 'style="--i:' . $i . '" class="ovl-block ', $html) ?>
        <?php endforeach; ?>
    </div>
    <footer class="ovl-foot">
        <?php if ($showBranding): ?><a class="ovl-brand" href="<?= e(url('/')) ?>"><svg viewBox="0 0 32 32" aria-hidden="true"><circle cx="13" cy="16" r="6.2" fill="none" stroke="currentColor" stroke-width="2.6"/><path d="M19.5 10.5v11" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"/><circle cx="23.6" cy="21.4" r="1.9" fill="currentColor"/></svg><?= e($siteName === 'OviLink' ? 'Made with OviLink' : $siteName) ?></a><?php endif; ?>
        <?php if ($reportUrl && !$preview): ?><a class="ovl-report" href="<?= e($reportUrl) ?>" rel="nofollow">Report</a><?php endif; ?>
    </footer>
</main>
