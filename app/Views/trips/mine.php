<section class="page-heading"><p class="eyebrow">DRIVER DASHBOARD</p><h1>My trips</h1><a class="btn primary" href="<?= e(app_url('trips/create')) ?>">+ Offer a ride</a></section>
<div class="table-wrap"><table><thead><tr><th>Route</th><th>Departure</th><th>Seats</th><th>Fare</th><th>Actions</th></tr></thead><tbody>
<?php foreach ($trips as $trip): ?><tr>
<td><?= e($trip['origin']) ?> → <?= e($trip['destination']) ?></td><td><?= e(date('d M Y H:i', strtotime($trip['departure_time']))) ?></td>
<td><?= (int)$trip['seats_available'] ?></td><td><?= number_format((float)$trip['fare'], 0) ?> RWF</td>
<td class="actions"><a href="<?= e(app_url('trips/edit') . '&id=' . (int)$trip['trip_id']) ?>">Edit</a>
<form method="post" action="<?= e(app_url('trips/delete')) ?>" onsubmit="return confirm('Delete this trip?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$trip['trip_id'] ?>"><button class="link-danger">Delete</button></form></td>
</tr><?php endforeach; ?>
<?php if (!$trips): ?><tr><td colspan="5">You have not published any trips.</td></tr><?php endif; ?>
</tbody></table></div>
