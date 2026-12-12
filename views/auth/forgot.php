<?php $title = 'Reset password'; ?>
<h1>Reset your password</h1>
<p class="muted">We’ll email you a link to choose a new one.</p>
<?php if (!$mailConfigured): ?><p class="pill pill--warn" style="height:auto;padding:8px 12px;margin-top:14px">Email isn’t configured on this server, so reset links are written to the server log. Ask your administrator, or run <code>php bin/ovilink reset-password</code>.</p><?php endif; ?>
<form method="post" action="<?= e(path('forgot')) ?>">
    <?= csrf_field() ?>
    <div class="field"><label for="email">Email</label><input class="input" id="email" type="email" name="email" required autocomplete="email"></div>
    <button class="btn btn--primary btn--lg" type="submit">Send reset link</button>
</form>
<p class="auth__alt"><a href="<?= e(path('login')) ?>">Back to sign in</a></p>
