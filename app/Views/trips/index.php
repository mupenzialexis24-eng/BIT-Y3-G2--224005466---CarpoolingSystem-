<section class="page-heading">
    <p class="eyebrow">DISCOVER A JOURNEY</p>
    <h1>Find your ride</h1>
    <p class="muted">Search routes, choose a departure date and compare fares. Results update without reloading.</p>
</section>

<form id="trip-filter-form" class="search-panel" method="get" action="index.php">
    <input type="hidden" name="route" value="trips">
    <div class="filter-grid">
        <label for="trip-search">Route or driver
            <input id="trip-search" name="q" type="search" placeholder="Kigali, Huye, driver name…" value="<?= e($q) ?>" autocomplete="off">
        </label>
        <label for="trip-date">Departure date
            <input id="trip-date" name="date" type="date" value="<?= e($filters['date'] ?? '') ?>">
        </label>
        <label for="max-fare">Maximum fare (RWF)
            <input id="max-fare" name="max_fare" type="number" min="0" step="100" placeholder="Any fare" value="<?= e($filters['max_fare'] ?? '') ?>">
        </label>
        <label for="availability-filter">Seat availability
            <select id="availability-filter" name="availability">
                <option value="">All trips</option>
                <option value="available" <?= ($filters['availability'] ?? '') === 'available' ? 'selected' : '' ?>>Seats available</option>
            </select>
        </label>
    </div>
    <div class="filter-actions">
        <button class="btn primary" type="submit">Apply filters</button>
        <a class="btn secondary" href="<?= e(app_url('trips')) ?>" id="clear-filters">Clear filters</a>
        <span id="trip-count" class="muted small"><?= count($trips) ?> ride(s) found</span>
    </div>
</form>

<p id="trip-status" class="live-status" role="status" aria-live="polite"></p>
<div id="trip-results" class="trip-grid" aria-live="polite" data-csrf="<?= e(csrf_token()) ?>"
     data-api-url="<?= e(app_url('api/trips')) ?>"
     data-book-url="<?= e(app_url('api/bookings/create')) ?>"
     data-can-book="<?= current_user() && current_user()['role'] === 'passenger' ? '1' : '0' ?>"
     data-logged-in="<?= current_user() ? '1' : '0' ?>">
<?php if (!$trips): ?>
    <div class="empty-state">No matching rides found. Try clearing a filter or searching another route.</div>
<?php else: foreach ($trips as $trip): ?>
    <article class="trip-card" data-trip-id="<?= (int)$trip['trip_id'] ?>">
        <div class="trip-route"><strong><?= e($trip['origin']) ?></strong><span>→</span><strong><?= e($trip['destination']) ?></strong></div>
        <p class="muted">Driver: <?= e($trip['driver_name']) ?></p>
        <div class="trip-meta"><span><?= e(date('d M Y, H:i', strtotime($trip['departure_time']))) ?></span><span><?= (int)$trip['seats_left'] ?> seats left</span></div>
        <div class="trip-bottom"><strong class="fare"><?= number_format((float)$trip['fare'], 0) ?> RWF / seat</strong>
            <button class="text-button js-trip-details" type="button" data-origin="<?= e($trip['origin']) ?>" data-destination="<?= e($trip['destination']) ?>" data-driver="<?= e($trip['driver_name']) ?>" data-departure="<?= e(date('d M Y, H:i', strtotime($trip['departure_time']))) ?>" data-seats="<?= (int)$trip['seats_left'] ?>" data-fare="<?= number_format((float)$trip['fare'], 0) ?>">Details</button>
        </div>
        <?php if (current_user() && current_user()['role'] === 'passenger' && (int)$trip['seats_left'] > 0): ?>
            <form method="post" action="<?= e(app_url('bookings/create')) ?>" class="book-inline js-book-form">
                <?= csrf_field() ?><input type="hidden" name="trip_id" value="<?= (int)$trip['trip_id'] ?>">
                <label class="sr-only" for="seats-<?= (int)$trip['trip_id'] ?>">Seats to book</label>
                <input id="seats-<?= (int)$trip['trip_id'] ?>" type="number" name="seats_booked" value="1" min="1" max="8" aria-label="Seats to book">
                <button class="btn small-btn primary" type="submit">Book seats</button>
            </form>
        <?php elseif (!current_user()): ?><a href="<?= e(app_url('login')) ?>">Log in to book →</a><?php endif; ?>
    </article>
<?php endforeach; endif; ?>
</div>

<div id="trip-detail-modal" class="modal" hidden role="dialog" aria-modal="true" aria-labelledby="trip-modal-title">
    <div class="modal-content">
        <button type="button" class="modal-close" data-modal-close aria-label="Close details">×</button>
        <p class="eyebrow">RIDE DETAILS</p>
        <h2 id="trip-modal-title">Journey</h2>
        <dl class="detail-list">
            <div><dt>Driver</dt><dd id="modal-driver"></dd></div>
            <div><dt>Departure</dt><dd id="modal-departure"></dd></div>
            <div><dt>Available seats</dt><dd id="modal-seats"></dd></div>
            <div><dt>Fare per seat</dt><dd id="modal-fare"></dd></div>
        </dl>
        <button type="button" class="btn secondary" data-modal-close>Close</button>
    </div>
</div>
