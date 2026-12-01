<?php
/** Variables expected: $veterinaires, $message, $error, $editing, $villes */
?>

<?php if ($message): ?><div class="alert alert-ok"><?= htmlspecialchars($message) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

<?php include __DIR__ . '/vet-form.php'; ?>

<div class="table-wrap">
  <table>
    <tr><th>Name</th><th>Specialty</th><th>City</th><th>Phone</th><th>Email</th><th></th></tr>
    <?php if (empty($veterinaires)): ?>
      <tr><td colspan="6">Nothing here yet.</td></tr>
    <?php else: ?>
      <?php foreach ($veterinaires as $v): ?>
        <tr>
          <td><?= htmlspecialchars($v['nom']) ?></td>
          <td><?= htmlspecialchars($v['specialite']) ?></td>
          <td><?= htmlspecialchars($v['nom_ville']) ?></td>
          <td><?= htmlspecialchars($v['telephone'] ?? '') ?></td>
          <td><?= htmlspecialchars($v['email'] ?? '') ?></td>
          <td>
            <a href="vets.php?edit=<?= (int) $v['id_veterinaire'] ?>">Edit</a>
            &nbsp;
            <a href="vets.php?delete=<?= (int) $v['id_veterinaire'] ?>" onclick="return confirm('Delete this veterinarian?')">Delete</a>
          </td>
        </tr>
      <?php endforeach; ?>
    <?php endif; ?>
  </table>
</div>
