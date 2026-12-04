<?php
/**
 * Variables expected: $animals, $message, $error, $editing, $office
 */
$typeIcon = [
    'Dog' => '🐶', 'Cat' => '🐱', 'Bird' => '🐦', 'Rabbit' => '🐰', 'Reptile' => '🦎', 'Other' => '🐾',
];
?>

<?php if ($message): ?><div class="alert alert-ok"><?= htmlspecialchars($message) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

<?php include __DIR__ . '/animal-form.php'; ?>

<?php if (empty($animals)): ?>
  <p class="data-empty">Nothing here yet.</p>
<?php else: ?>
  <div class="data-grid">
    <?php foreach ($animals as $a): ?>
      <div class="data-card">
        <div class="data-card-head">
          <?php if (!empty($a['photo'])): ?>
            <img class="data-card-photo" src="../<?= htmlspecialchars($a['photo']) ?>" alt="<?= htmlspecialchars($a['nom']) ?>">
          <?php else: ?>
            <span class="data-card-photo data-card-photo-placeholder"><?= $typeIcon[$a['type']] ?? '🐾' ?></span>
          <?php endif; ?>
          <div style="flex:1">
            <div class="data-card-title">
              <?= htmlspecialchars($a['nom']) ?>
            </div>
            <div class="data-card-sub"><?= htmlspecialchars($a['type']) ?><?= $a['race'] ? ' &middot; ' . htmlspecialchars($a['race']) : '' ?></div>
          </div>
          <?php if ($a['age'] !== null && $a['age'] !== ''): ?>
            <span class="badge badge-confirmed"><?= (int) $a['age'] ?> yo</span>
          <?php endif; ?>
        </div>
        <div class="data-card-body">
          <div class="row"><span class="k">Owner</span><span><?= htmlspecialchars($a['nom_proprietaire']) ?></span></div>
          <?php if ($a['email_proprietaire']): ?>
            <div class="row"><span class="k">Email</span><span><?= htmlspecialchars($a['email_proprietaire']) ?></span></div>
          <?php endif; ?>
          <?php if ($a['telephone_proprietaire']): ?>
            <div class="row"><span class="k">Phone</span><span><?= htmlspecialchars($a['telephone_proprietaire']) ?></span></div>
          <?php endif; ?>
          <?php if ($a['notes']): ?>
            <div class="row"><span class="k">Notes</span><span><?= htmlspecialchars($a['notes']) ?></span></div>
          <?php endif; ?>
        </div>
        <div class="data-card-actions">
          <a href="pets.php?edit=<?= (int) $a['id_animal'] ?>">Edit</a>
          <a href="pets.php?delete=<?= (int) $a['id_animal'] ?>" onclick="return confirm('Delete this pet?')">Delete</a>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
