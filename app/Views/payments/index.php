<section class="page-heading"><p class="eyebrow">PAYMENT RECORDS</p><h1>Payments</h1><p class="muted">Save a classroom demonstration payment record for a confirmed booking. No money is transferred.</p></section>
<div class="payment-panel">
<h2>Create a payment record</h2>
<form method="post" action="<?= e(app_url('payments/create')) ?>" class="payment-form">
<?= csrf_field() ?>
<label>Confirmed booking<select name="booking_id" required><option value="">Choose a booking</option>
<?php foreach ($bookings as $b): if ($b['status'] === 'confirmed'): ?>
<option value="<?= (int)$b['booking_id'] ?>">#<?= (int)$b['booking_id'] ?> — <?= e($b['origin']) ?> to <?= e($b['destination']) ?> (<?= (int)$b['seats_booked'] ?> seat(s))</option>
<?php endif; endforeach; ?></select></label>
<label>Method<select name="method" required><option>Mobile Money</option><option>Cash</option><option>Bank Transfer</option></select></label>
<button class="btn primary">Save demo payment</button>
</form></div>
<h2 class="subheading">Payment history</h2>
<div class="table-wrap"><table><thead><tr><th>Payment</th><th>Booking</th><th>Journey</th><th>Amount</th><th>Method</th><th>Paid at</th></tr></thead><tbody>
<?php foreach ($payments as $p): ?><tr><td>#<?= (int)$p['payment_id'] ?></td><td>#<?= (int)$p['booking_id'] ?></td><td><?= e($p['origin']) ?> → <?= e($p['destination']) ?></td><td><?= number_format((float)$p['amount'], 0) ?> RWF</td><td><?= e($p['method']) ?></td><td><?= e($p['paid_at']) ?></td></tr><?php endforeach; ?>
<?php if (!$payments): ?><tr><td colspan="6">No payment records yet.</td></tr><?php endif; ?>
</tbody></table></div>
