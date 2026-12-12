<?php $title = 'API'; $paths = $spec['paths'] ?? []; ?>
<main class="mini" id="main" style="max-width:900px">
    <a class="brand" href="<?= e(path('/')) ?>"><?php require OVILINK_ROOT . '/views/partials/logo.php'; ?><span><?= e($app->settings()->get('site_name')) ?> API</span></a>
    <h1>REST API v1</h1>
    <p class="muted" style="margin:8px 0 18px"><?= e($spec['info']['description'] ?? '') ?></p>
    <div class="card" style="margin-bottom:18px"><div class="card__body stack-sm">
        <p><strong>Base URL</strong> <code><?= e(url('api/v1')) ?></code></p>
        <p><strong>Authentication</strong> Create a token in <a href="<?= e(path('dashboard/account#api')) ?>">Account → API tokens</a>, then send <code>Authorization: Bearer ovl_…</code>.</p>
        <p><strong>Machine-readable spec</strong> <a href="<?= e(path('api/v1/openapi.json')) ?>">openapi.json</a> (OpenAPI 3.1) — import it into Postman, Insomnia or any client generator.</p>
        <p><strong>Errors</strong> JSON <code>{"error":{"status":422,"message":"…","fields":{"slug":"…"}}}</code>. Rate limits return <code>429</code>.</p>
    </div></div>
    <?php foreach ($paths as $p => $ops): foreach ($ops as $method => $op): ?>
    <section class="card" style="margin-bottom:10px" id="<?= e($op['operationId'] ?? '') ?>"><div class="card__body stack-sm">
        <div class="row"><span class="pill <?= ['get' => 'pill--ok', 'post' => 'pill--accent', 'patch' => 'pill--warn', 'delete' => 'pill--danger'][$method] ?? '' ?>"><?= e(strtoupper($method)) ?></span><code><?= e($p) ?></code></div>
        <strong><?= e($op['summary'] ?? '') ?></strong>
        <?php if (!empty($op['description'])): ?><p class="small muted"><?= e($op['description']) ?></p><?php endif; ?>
    </div></section>
    <?php endforeach; endforeach; ?>
</main>
