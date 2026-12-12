<?php $title = 'Create your page'; ?>
<h1>Create your page</h1>
<p class="muted">One link for everything you make. Free, private analytics, no ads.</p>
<form method="post" action="<?= e(path('register')) ?>">
    <?= csrf_field() ?>
    <div class="field"><label for="name">Your name</label><input class="input" id="name" name="name" required maxlength="120" autocomplete="name"></div>
    <div class="field"><label for="slug">Your URL</label>
        <div class="input-group"><span class="prefix"><?= e(preg_replace('#^https?://#', '', url('/'))) ?></span><input class="input" id="slug" name="slug" required maxlength="64" pattern="[a-z0-9][a-z0-9_\-]*" data-slug-from="#name" autocapitalize="off" spellcheck="false"></div></div>
    <div class="field"><label for="email">Email</label><input class="input" id="email" type="email" name="email" required autocomplete="email"></div>
    <div class="field"><label for="password">Password</label><input class="input" id="password" type="password" name="password" required minlength="10" autocomplete="new-password"><span class="help">At least 10 characters.</span></div>
    <div class="sr-only" aria-hidden="true"><label>Leave empty<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
    <button class="btn btn--primary btn--lg" type="submit">Create my page</button>
</form>
<p class="auth__alt">Already have an account? <a href="<?= e(path('login')) ?>">Sign in</a></p>
