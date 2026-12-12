<?php $title = 'Sign in'; ?>
<h1>Welcome back</h1>
<p class="muted">Sign in to edit your pages.</p>
<form method="post" action="<?= e(path('login')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="next" value="<?= e($next) ?>">
    <div class="field"><label for="email">Email</label><input class="input" id="email" type="email" name="email" required autocomplete="email" autofocus></div>
    <div class="field"><label for="password">Password</label><input class="input" id="password" type="password" name="password" required autocomplete="current-password">
        <a class="help" href="<?= e(path('forgot')) ?>">Forgot your password?</a></div>
    <button class="btn btn--primary btn--lg" type="submit">Sign in</button>
</form>
<?php if ($canRegister): ?><p class="auth__alt">New here? <a href="<?= e(path('register')) ?>">Create your free page</a></p><?php endif; ?>
