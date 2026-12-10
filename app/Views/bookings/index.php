<section class="page-heading"><p class="eyebrow">PASSENGER DASHBOARD</p><h1>My bookings</h1><p class="muted">Review, update or cancel your seat reservations.</p></section>
<div class="table-wrap"><table><thead><tr><th>Journey</th><th>Departure</th><th>Driver</th><th>Seats</th><th>Status</th><th>Manage</th></tr></thead><tbody>
<?php foreach ($bookings as $b): ?><tr>
<td><?= e($b['origin']) ?> → <?= e($b['destination']) ?></td><td><?= e(date('d M Y H:i', strtotime($b['departure_time']))) ?></td>
<td><?= e($b['driver_name']) ?></td><td>
<form class="seat-update" method="post" action="<?= e(app_url('bookings/update')) ?>"><?= csrf_field() ?><input type="hidden" name="booking_id" value="<?= (int)$b['booking_id'] ?>"><input type="number" name="seats_booked" min="1" max="8" value="<?= (int)$b['seats_booked'] ?>"><button class="text-button">Update</button></form>
</td><td><span class="status"><?= e($b['status']) ?></span></td><td class="actions">
<?php if ($b['status'] === 'confirmed'): ?><form method="post" action="<?= e(app_url('bookings/cancel')) ?>"><?= csrf_field() ?><input type="hidden" name="booking_id" value="<?= (int)$b['booking_id'] ?>"><button class="link-danger">Cancel</button></form><?php endif; ?>
<form method="post" action="<?= e(app_url('bookings/delete')) ?>" onsubmit="return confirm('Permanently delete this booking?')"><?= csrf_field() ?><input type="hidden" name="booking_id" value="<?= (int)$b['booking_id'] ?>"><button class="link-danger">Delete</button></form>
</td></tr><?php endforeach; ?>
<?php if (!$bookings): ?><tr><td colspan="6">No bookings yet. <a href="<?= e(app_url('trips')) ?>">Find a ride</a>.</td></tr><?php endif; ?>
</tbody></table></div>
