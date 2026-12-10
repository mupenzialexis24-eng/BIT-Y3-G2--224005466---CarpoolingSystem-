<section class="form-shell narrow">
    <p class="eyebrow">WELCOME BACK</p><h1>Log in</h1>
    <p class="muted">Continue your journey with RideShare.</p>
    <?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
    <form method="post" class="form-card">
        <?= csrf_field() ?>
        <label>Email address<input type="email" name="email" required autocomplete="username"></label>
        <label>Password<input type="password" name="password" required autocomplete="current-password"></label>
        <button class="btn primary full" type="submit">Log in</button>
    </form>
    <p class="form-foot">New to RideShare? <a href="<?= e(app_url('register')) ?>">Create an account</a></p>
</section>
