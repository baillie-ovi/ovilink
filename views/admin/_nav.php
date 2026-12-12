<nav class="seg" aria-label="Admin sections" style="margin-bottom:22px;flex-wrap:wrap">
    <?php foreach (['overview' => ['admin', 'Overview'], 'users' => ['admin/users', 'Users'], 'profiles' => ['admin/profiles', 'Profiles'], 'reports' => ['admin/reports', 'Reports' . ($counts['reports'] ? ' · ' . $counts['reports'] : '')], 'verification' => ['admin/verification', 'Verification' . ($counts['verification'] ? ' · ' . $counts['verification'] : '')], 'settings' => ['admin/settings', 'Settings'], 'audit' => ['admin/audit', 'Audit log']] as $k => [$href, $label]): ?>
    <a href="<?= e(path($href)) ?>" class="<?= $section === $k ? 'is-on' : '' ?>" <?= $section === $k ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
    <?php endforeach; ?>
</nav>
