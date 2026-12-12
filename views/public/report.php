<?php $title = 'Report a page'; ?>
<main class="mini" id="main">
    <a class="brand" href="<?= e(path('/')) ?>"><?php require OVILINK_ROOT . '/views/partials/logo.php'; ?><span><?= e($app->settings()->get('site_name')) ?></span></a>
    <?php if ($done): ?>
    <h1>Thanks — we’ve received your report</h1>
    <p class="muted" style="margin-top:8px">The site administrators will review <strong>/<?= e($profile['slug']) ?></strong>.</p>
    <p style="margin-top:20px"><a class="btn" href="<?= e(path($profile['slug'])) ?>">Back to the page</a></p>
    <?php else: ?>
    <h1>Report “<?= e($profile['title']) ?>”</h1>
    <p class="muted" style="margin:8px 0 20px">Tell us what’s wrong with <code>/<?= e($profile['slug']) ?></code>. Reports are confidential.</p>
    <form method="post" action="<?= e(path('report/' . $profile['slug'])) ?>" class="stack card card__body">
        <input type="hidden" name="_ft" value="<?= e($token) ?>">
        <fieldset class="stack-sm" style="border:0;padding:0;margin:0"><legend class="label" style="margin-bottom:8px">Reason</legend>
            <?php foreach (\OviLink\Controllers\PublicController::REPORT_REASONS as $k => $l): ?><label class="check"><input type="radio" name="reason" value="<?= e($k) ?>" required><?= e($l) ?></label><?php endforeach; ?>
        </fieldset>
        <div class="field"><label for="details">Details</label><textarea class="textarea" id="details" name="details" required minlength="10" maxlength="2000" placeholder="What did you see? Include links if you can."></textarea></div>
        <div class="field"><label for="email">Your email <span class="subtle">(optional, if you’d like a reply)</span></label><input class="input" type="email" id="email" name="email" maxlength="190"></div>
        <div class="sr-only" aria-hidden="true"><label>Leave empty<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
        <div><button class="btn btn--primary" type="submit">Send report</button></div>
    </form>
    <?php if ($app->settings()->get('abuse_contact')): ?><p class="small muted" style="margin-top:14px">Urgent? Email <a href="mailto:<?= e($app->settings()->get('abuse_contact')) ?>"><?= e($app->settings()->get('abuse_contact')) ?></a>.</p><?php endif; ?>
    <?php endif; ?>
</main>
