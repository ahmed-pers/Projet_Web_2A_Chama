<?php
/**
 * Variables expected: $animals, $message, $error, $editing, $office
 */
?>

<?php if ($message): ?><div class="alert alert-ok"><?= htmlspecialchars($message) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

<?php include __DIR__ . '/animal-form.php'; ?>

<div class="table-wrap">
  <table>
    <tr>
      <th>Name</th><th>Type</th><th>Breed</th><th>Age</th>
      <th>Owner</th><th>Owner email</th><th>Owner phone</th><th>Notes</th><th></th>
    </tr>
    <?php if (empty($animals)): ?>
      <tr><td colspan="9">Nothing here yet.</td></tr>
    <?php else: ?>
      <?php foreach ($animals as $a): ?>
        <tr>
          <td><?= htmlspecialchars($a['nom']) ?></td>
          <td><?= htmlspecialchars($a['type']) ?></td>
          <td><?= htmlspecialchars($a['race'] ?? '') ?></td>
          <td><?= htmlspecialchars((string) ($a['age'] ?? '')) ?></td>
          <td><?= htmlspecialchars($a['nom_proprietaire']) ?></td>
          <td><?= htmlspecialchars($a['email_proprietaire'] ?? '') ?></td>
          <td><?= htmlspecialchars($a['telephone_proprietaire'] ?? '') ?></td>
          <td><?= htmlspecialchars($a['notes'] ?? '') ?></td>
          <td>
            <a href="pets.php?edit=<?= (int) $a['id_animal'] ?>">Edit</a>
            &nbsp;
            <a href="pets.php?delete=<?= (int) $a['id_animal'] ?>" onclick="return confirm('Delete this pet?')">Delete</a>
          </td>
        </tr>
      <?php endforeach; ?>
    <?php endif; ?>
  </table>
</div>
