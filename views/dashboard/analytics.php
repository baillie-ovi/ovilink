<?php
$title = 'Analytics · ' . $profile['title'];
$t = $summary['totals'];
$base = path('dashboard/p/' . $profile['id'] . '/analytics');
$maxBlock = max(1, ...array_map(fn ($b) => $b['clicks'], $summary['blocks'] ?: [['clicks' => 1]]));
$dimLabels = ['referrer' => 'Top sources', 'device' => 'Devices', 'browser' => 'Browsers', 'country' => 'Countries'];
?>
<div class="page-head">
    <div><h1>Analytics</h1><p><?= e($profile['title']) ?> · <?= e(gmdate('j M Y', strtotime($summary['from']))) ?> – <?= e(gmdate('j M Y', strtotime($summary['to']))) ?> (UTC)</p></div>
    <div class="row">
        <nav class="seg" aria-label="Date range">
            <?php foreach ([7 => '7 days', 30 => '30 days', 90 => '90 days', 365 => '12 months'] as $d => $l): ?>
            <a href="<?= e($base . '?days=' . $d) ?>" class="<?= $days === $d ? 'is-on' : '' ?>" <?= $days === $d ? 'aria-current="page"' : '' ?>><?= $l ?></a>
            <?php endforeach; ?>
        </nav>
        <a class="btn" href="<?= e(path('dashboard/p/' . $profile['id'] . '/analytics.csv') . '?from=' . $summary['from'] . '&to=' . $summary['to']) ?>"><?= icon('download') ?>CSV</a>
    </div>
</div>
<div class="stats">
    <div class="stat"><div class="stat__label"><?= icon('eye') ?>Profile views</div><div class="stat__value"><?= number_format($t['views']) ?></div></div>
    <div class="stat"><div class="stat__label"><?= icon('users') ?>Unique visitors</div><div class="stat__value"><?= number_format($t['visitors']) ?></div></div>
    <div class="stat"><div class="stat__label"><?= icon('link') ?>Link clicks</div><div class="stat__value"><?= number_format($t['clicks']) ?></div></div>
    <div class="stat"><div class="stat__label"><?= icon('activity') ?>Click-through rate</div><div class="stat__value"><?= e((string) $t['ctr']) ?>%</div></div>
</div>
<div class="card" style="margin-bottom:16px">
    <div class="card__head"><h2>Over time</h2><div class="legend"><span><i style="background:var(--accent)"></i>Views</span><span><i style="background:var(--teal)"></i>Clicks</span></div></div>
    <div class="card__body"><?php if ($t['views'] + $t['clicks'] === 0): ?><div class="empty"><?= icon('chart') ?><h3>No visits in this period yet</h3><p>Share your link — views appear here within seconds.</p></div><?php else: ?><div class="chart" data-chart="<?= e(json_out($summary['series'])) ?>"></div><?php endif; ?></div>
</div>
<div class="grid-2">
    <div class="card"><div class="card__head"><h2>Clicks by block</h2></div><div class="card__body">
        <?php if (!$summary['blocks']): ?><p class="muted">No clicks yet.</p><?php else: ?>
        <div class="bars"><?php foreach ($summary['blocks'] as $b): $bt = $titles[$b['block_id']] ?? ['title' => 'Deleted block', 'type' => '']; ?>
            <div class="bar"><span class="bar__label"><?= e($bt['title']) ?> <span class="subtle tiny"><?= e($bt['type']) ?></span></span><span class="bar__value"><?= number_format($b['clicks']) ?> · <?= $t['views'] ? round($b['clicks'] / $t['views'] * 100, 1) : 0 ?>% CTR</span><span class="bar__track"><span class="bar__fill" style="width:<?= round($b['clicks'] / $maxBlock * 100) ?>%"></span></span></div>
        <?php endforeach; ?></div><?php endif; ?>
    </div></div>
    <?php foreach (['referrer', 'device', 'browser', 'country'] as $dim): if ($dim === 'country' && !$countryEnabled) continue; $vals = $summary['dimensions'][$dim] ?? []; $tot = max(1, array_sum(array_column($vals, 'count'))); ?>
    <div class="card"><div class="card__head"><h2><?= $dimLabels[$dim] ?></h2></div><div class="card__body">
        <?php if (!$vals): ?><p class="muted">Nothing yet.</p><?php else: ?><div class="bars"><?php foreach ($vals as $v): ?>
            <div class="bar"><span class="bar__label"><?= e($dim === 'device' ? ucfirst($v['value']) : $v['value']) ?></span><span class="bar__value"><?= number_format($v['count']) ?> · <?= round($v['count'] / $tot * 100) ?>%</span><span class="bar__track"><span class="bar__fill" style="width:<?= round($v['count'] / $tot * 100) ?>%"></span></span></div>
        <?php endforeach; ?></div><?php endif; ?>
    </div></div>
    <?php endforeach; ?>
</div>
<p class="help" style="margin-top:18px"><?= icon('lock') ?> Privacy-first: no cookies, no IP addresses stored, no cross-site tracking. Unique visitors use a daily-rotating anonymous hash that is deleted after each day.<?= $countryEnabled ? '' : ' Country reports are off — an admin can enable them if the site sits behind a proxy that provides a country header.' ?></p>
