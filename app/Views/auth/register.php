<section class="form-shell narrow">
    <p class="eyebrow">CREATE YOUR ACCOUNT</p><h1>Join RideShare</h1>
    <p class="muted">Create an account as a driver or passenger.</p>
    <?php foreach ($errors as $error): ?><div class="alert error"><?= e($error) ?></div><?php endforeach; ?>
    <form method="post" class="form-card">
        <?= csrf_field() ?>
        <label>Username<input name="username" required minlength="2" maxlength="60" value="<?= e($old['username'] ?? '') ?>"></label>
        <label>Email address<input type="email" name="email" required value="<?= e($old['email'] ?? '') ?>"></label>
        <label>Password<input type="password" name="password" required minlength="8" autocomplete="new-password"><small>At least 8 characters.</small></label>
        <label>Account type<select name="role"><option value="passenger" <?= ($old['role'] ?? '') === 'passenger' ? 'selected' : '' ?>>Passenger</option><option value="driver" <?= ($old['role'] ?? '') === 'driver' ? 'selected' : '' ?>>Driver</option></select></label>
        <button class="btn primary full" type="submit">Create account</button>
    </form>
    <p class="form-foot">Already registered? <a href="<?= e(app_url('login')) ?>">Log in</a></p>
</section>
