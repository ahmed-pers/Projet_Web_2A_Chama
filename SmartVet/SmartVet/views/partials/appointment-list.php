<?php
/**
 * Variables expected: $appointments (joined with animal + vet), $message, $error,
 * $editing, $animalList, $vetList, $office
 */
?>

<?php if ($message): ?><div class="alert alert-ok"><?= htmlspecialchars($message) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

<?php include __DIR__ . '/appointment-form.php'; ?>

<div class="table-wrap">
  <table>
    <tr>
      <th>Date</th><th>Time</th><th>Pet</th><th>Owner</th><th>Veterinarian</th>
      <th>Reason</th><th>Status</th><th></th>
    </tr>
    <?php if (empty($appointments)): ?>
      <tr><td colspan="8">Nothing here yet.</td></tr>
    <?php else: ?>
      <?php foreach ($appointments as $r): ?>
        <tr>
          <td><?= htmlspecialchars($r['date_rdv']) ?></td>
          <td><?= htmlspecialchars($r['heure']) ?></td>
          <td><?= htmlspecialchars($r['animal_nom']) ?> (<?= htmlspecialchars($r['animal_type']) ?>)</td>
          <td><?= htmlspecialchars($r['nom_proprietaire']) ?></td>
          <td><?= htmlspecialchars($r['veterinaire_nom']) ?></td>
          <td><?= htmlspecialchars($r['motif']) ?></td>
          <td><?= htmlspecialchars($r['statut']) ?></td>
          <td>
            <a href="appointments.php?edit=<?= (int) $r['id_rdv'] ?>">Edit</a>
            &nbsp;
            <a href="appointments.php?delete=<?= (int) $r['id_rdv'] ?>" onclick="return confirm('Delete this appointment?')">Delete</a>
          </td>
        </tr>
      <?php endforeach; ?>
    <?php endif; ?>
  </table>
</div>
