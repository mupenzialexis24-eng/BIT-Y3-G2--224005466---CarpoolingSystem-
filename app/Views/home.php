<section class="hero">
    <div class="hero-copy">
        <p class="eyebrow">SMARTER JOURNEYS. SHARED COSTS.</p>
        <h1>Where you're going,<br><span>let's go together.</span></h1>
        <p>Find a seat, offer a ride and make everyday journeys more affordable by sharing the trip.</p>
        <div class="hero-actions">
            <a class="btn primary" href="<?= e(app_url('trips')) ?>">Find a ride</a>
            <?php if (current_user() && current_user()['role'] === 'driver'): ?>
                <a class="btn secondary" href="<?= e(app_url('trips/create')) ?>">Offer a ride</a>
            <?php else: ?>
                <a class="btn secondary" href="<?= e(app_url('register')) ?>">Get started</a>
            <?php endif; ?>
        </div>
    </div>
    <div class="hero-card">
        <div class="route-icon">↗</div><p class="eyebrow">THE IDEA IS SIMPLE</p>
        <h2>One car.<br>Several destinations.</h2>
        <p>Drivers publish available seats. Passengers reserve seats and share the fare.</p>
        <div class="mini-route"><span>Kigali</span><i></i><span>Huye</span></div>
    </div>
</section>

<section class="stats-row" id="home-stats" data-stats-url="<?= e(app_url('api/dashboard')) ?>">
    <div class="stat-card"><strong data-stat="total_trips"><?= (int)($stats['total_trips'] ?? 0) ?></strong><span>Published trips</span></div>
    <div class="stat-card"><strong data-stat="upcoming_trips"><?= (int)($stats['upcoming_trips'] ?? 0) ?></strong><span>Upcoming trips</span></div>
    <div class="stat-card"><strong data-stat="open_trips"><?= (int)($stats['open_trips'] ?? 0) ?></strong><span>Trips with seats</span></div>
</section>
<section class="section-heading">
    <div><p class="eyebrow">AVAILABLE JOURNEYS</p><h2>Upcoming rides</h2></div>
    <a class="text-link" href="<?= e(app_url('trips')) ?>">View all rides →</a>
</section>
<div class="trip-grid">
<?php if (!$trips): ?>
    <div class="empty-state">No upcoming trips yet. Drivers can log in and publish the first ride.</div>
<?php else: foreach ($trips as $trip): ?>
    <article class="trip-card">
        <div class="trip-route"><strong><?= e($trip['origin']) ?></strong><span>→</span><strong><?= e($trip['destination']) ?></strong></div>
        <p class="muted">Driver: <?= e($trip['driver_name']) ?></p>
        <div class="trip-meta"><span><?= e(date('d M Y, H:i', strtotime($trip['departure_time']))) ?></span><span><?= (int)$trip['seats_left'] ?> seats left</span></div>
        <div class="trip-bottom"><strong class="fare"><?= number_format((float)$trip['fare'], 0) ?> RWF</strong><a href="<?= e(app_url('trips')) ?>">Details →</a></div>
    </article>
<?php endforeach; endif; ?>
</div>
