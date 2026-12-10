<?php
$isEditing = !empty($item['trip_id']);
$formAction = url('trip-form', $isEditing ? ['id' => (int)$item['trip_id']] : []);
?>
<section class="form-shell">
 <div class="form-intro"><span class="eyebrow">DRIVER WORKSPACE</span><h1><?= $isEditing ? 'Edit trip' : 'Publish a trip' ?></h1><p>Give passengers clear and accurate travel details.</p></div>
 <form method="post" action="<?= e($formAction) ?>" class="panel form-grid two-col">
  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
  <?php if($isEditing): ?><input type="hidden" name="id" value="<?= (int)$item['trip_id'] ?>"><?php endif; ?>
  <label>Origin<input name="origin" type="text" maxlength="120" value="<?= e($item['origin']??'') ?>" required><?php if(isset($errors['origin'])): ?><small class="field-error"><?= e($errors['origin']) ?></small><?php endif; ?></label>
  <label>Destination<input name="destination" type="text" maxlength="120" value="<?= e($item['destination']??'') ?>" required><?php if(isset($errors['destination'])): ?><small class="field-error"><?= e($errors['destination']) ?></small><?php endif; ?></label>
  <label>Departure date and time<input name="departure_time" type="datetime-local" value="<?= e($item['departure_time']??'') ?>" required><?php if(isset($errors['departure_time'])): ?><small class="field-error"><?= e($errors['departure_time']) ?></small><?php endif; ?></label>
  <label>Available seats<input name="seats_available" type="number" min="1" max="8" value="<?= e($item['seats_available']??1) ?>" required><?php if(isset($errors['seats_available'])): ?><small class="field-error"><?= e($errors['seats_available']) ?></small><?php endif; ?></label>
  <label>Fare per seat (RWF)<input name="fare" type="number" min="0" step="0.01" value="<?= e($item['fare']??'') ?>" required><?php if(isset($errors['fare'])): ?><small class="field-error"><?= e($errors['fare']) ?></small><?php endif; ?></label>
  <label>Status<select name="status" required><?php foreach(['open','full','cancelled','completed'] as $status): ?><option value="<?= e($status) ?>" <?= ($item['status']??'open')===$status?'selected':'' ?>><?= e(ucfirst($status)) ?></option><?php endforeach; ?></select><?php if(isset($errors['status'])): ?><small class="field-error"><?= e($errors['status']) ?></small><?php endif; ?></label>
  <label class="wide">Description<textarea name="description" maxlength="500" rows="4"><?= e($item['description']??'') ?></textarea></label>
  <div class="wide form-buttons"><button type="submit" class="btn primary"><?= $isEditing?'Update trip':'Publish trip' ?></button><a class="btn secondary" href="<?= e(url('trips')) ?>">Cancel</a></div>
 </form>
</section>
