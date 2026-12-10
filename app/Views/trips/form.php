<section class="form-shell">
    <p class="eyebrow">DRIVER DASHBOARD</p><h1><?= e($heading) ?></h1>
    <?php foreach ($errors as $error): ?><div class="alert error"><?= e($error) ?></div><?php endforeach; ?>
    <form method="post" class="form-card two-col">
        <?= csrf_field() ?>
        <label>Origin<input name="origin" maxlength="120" required value="<?= e($trip['origin'] ?? '') ?>" placeholder="e.g. Kigali"></label>
        <label>Destination<input name="destination" maxlength="120" required value="<?= e($trip['destination'] ?? '') ?>" placeholder="e.g. Huye"></label>
        <label>Departure date and time<input type="datetime-local" name="departure_time" required value="<?= e($trip['departure_time'] ?? '') ?>"></label>
        <label>Available seats<input type="number" name="seats_available" min="1" max="20" required value="<?= e((string)($trip['seats_available'] ?? 3)) ?>"></label>
        <label>Fare per seat (RWF)<input type="number" name="fare" min="0" step="0.01" required value="<?= e((string)($trip['fare'] ?? '')) ?>"></label>
        <div class="form-actions"><button class="btn primary" type="submit">Save trip</button><a class="btn secondary" href="<?= e(app_url('trips/mine')) ?>">Cancel</a></div>
    </form>
</section>
