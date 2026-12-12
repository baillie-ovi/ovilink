<?php
$title = 'Paste links';
$builder = path('dashboard/p/' . $profile['id']);
$action = $builder . '/paste-links';
?>
<section class="card" style="max-width:44rem;margin-inline:auto;overflow-wrap:anywhere">
    <a href="<?= e($builder) ?>">Back to builder</a>
    <h1><?= $rows ? 'Preview links' : 'Paste links' ?></h1>
    <p>Import links into <strong><?= e($profile['title']) ?></strong>.</p>
    <?php if ($rows): ?>
        <p>No links have been added yet. Links already on this page will be skipped.</p>
        <?php if ($profile['is_published']): ?><p><strong>This page is live.</strong> New links will be visible immediately.</p><?php endif; ?>
        <ol>
            <?php foreach ($rows as $row): ?><li><strong><?= e($row['title']) ?></strong><br><?= e($row['url']) ?></li><?php endforeach; ?>
        </ol>
        <form method="post" action="<?= e($action) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="links" value="<?= e($input) ?>">
            <button type="submit" name="stage" value="add" class="btn btn--primary">Add links</button>
        </form>
    <?php endif; ?>
    <form method="post" action="<?= e($action) ?>" aria-labelledby="paste-label">
        <?= csrf_field() ?>
        <div class="field">
            <label for="paste-links" id="paste-label"><?= $rows ? 'Edit pasted links' : 'Links (required)' ?></label>
            <p id="paste-help">Paste one link per line, or use <code>Title | https://example.com</code>. Up to 20 links.</p>
            <?php if ($error): ?><p id="paste-error" role="alert"><?= e($error) ?></p><?php endif; ?>
            <textarea id="paste-links" name="links" rows="7" maxlength="12000" required aria-describedby="paste-help<?= $error ? ' paste-error' : '' ?>"<?= $error ? ' aria-invalid="true" autofocus' : '' ?> style="inline-size:100%;font-size:1rem"><?= e($input) ?></textarea>
        </div>
        <button type="submit" class="btn <?= $rows ? '' : 'btn--primary' ?>">Preview links</button>
    </form>
</section>
