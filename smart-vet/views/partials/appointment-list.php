<?php
/**
 * Variables expected: $appointments (joined with animal + vet), $message, $error,
 * $editing, $animalList, $vetList, $office
 */
?>

<?php if ($message): ?><div class="alert alert-ok"><?= htmlspecialchars($message) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

<?php include __DIR__ . '/appointment-form.php'; ?>

<?php if (empty($appointments)): ?>
  <p class="data-empty"><?= t('nothing_yet') ?></p>
<?php else: ?>
  <div class="data-grid">
    <?php foreach ($appointments as $r): ?>
      <div class="data-card">
        <div class="data-card-head">
          <div>
            <div class="data-card-title">🗓️ <?= htmlspecialchars($r['date_rdv']) ?> &middot; <?= htmlspecialchars($r['heure']) ?></div>
            <div class="data-card-sub"><?= htmlspecialchars($r['animal_nom']) ?> (<?= htmlspecialchars($r['animal_type']) ?>) &middot; <?= htmlspecialchars($r['nom_proprietaire']) ?></div>
          </div>
          <span class="badge badge-<?= htmlspecialchars($r['statut']) ?>"><?= t('status_' . strtolower($r['statut'])) ?></span>
        </div>
        <div class="data-card-body">
          <div class="row"><span class="k"><?= t('field_vet') ?></span><span><?= htmlspecialchars($r['veterinaire_nom']) ?></span></div>
          <div class="row"><span class="k"><?= t('field_reason') ?></span><span><?= htmlspecialchars($r['motif']) ?></span></div>
        </div>
        <div class="data-card-actions">
          <a href="appointments.php?edit=<?= (int) $r['id_rdv'] ?>"><?= t('edit') ?></a>
          <a href="appointments.php?delete=<?= (int) $r['id_rdv'] ?>" onclick="return confirm('<?= t('confirm_delete_appt') ?>')"><?= t('delete') ?></a>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
