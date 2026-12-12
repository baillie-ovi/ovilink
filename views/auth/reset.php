<?php $title = 'Choose a new password'; ?>
<h1>Choose a new password</h1>
<form method="post" action="<?= e(path('reset/' . $token)) ?>">
    <?= csrf_field() ?>
    <div class="field"><label for="password">New password</label><input class="input" id="password" type="password" name="password" required minlength="10" autocomplete="new-password" autofocus><span class="help">At least 10 characters.</span></div>
    <button class="btn btn--primary btn--lg" type="submit">Save password</button>
</form>
