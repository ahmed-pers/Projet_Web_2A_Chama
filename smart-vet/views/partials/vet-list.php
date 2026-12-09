<?php
/** Variables expected: $veterinaires, $message, $error, $editing, $villes */
?>

<?php if ($message): ?><div class="alert alert-ok"><?= htmlspecialchars($message) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

<?php include __DIR__ . '/vet-form.php'; ?>

<?php if (empty($veterinaires)): ?>
  <p class="data-empty"><?= t('nothing_yet') ?></p>
<?php else: ?>
  <div class="data-grid">
    <?php foreach ($veterinaires as $v): ?>
      <div class="data-card">
        <div class="data-card-head">
          <?php if (!empty($v['photo'])): ?>
            <img class="data-card-photo" src="../<?= htmlspecialchars($v['photo']) ?>" alt="<?= htmlspecialchars($v['nom']) ?>">
          <?php else: ?>
            <span class="data-card-photo data-card-photo-placeholder"><img src="../<?= htmlspecialchars($settings['site_logo'] ?? 'assets/img/smart-vet.png') ?>" alt=""></span>
          <?php endif; ?>
          <div style="flex:1">
            <div class="data-card-title"><?= htmlspecialchars($v['nom']) ?></div>
            <div class="data-card-sub"><?= htmlspecialchars($v['specialite']) ?> &middot; <?= htmlspecialchars($v['nom_ville']) ?></div>
          </div>
        </div>
        <div class="data-card-body">
          <?php if ($v['telephone']): ?>
            <div class="row"><span class="k"><?= t('phone_label') ?></span><span><?= htmlspecialchars($v['telephone']) ?></span></div>
          <?php endif; ?>
          <?php if ($v['email']): ?>
            <div class="row"><span class="k"><?= t('email_label') ?></span><span><?= htmlspecialchars($v['email']) ?></span></div>
          <?php endif; ?>
        </div>
        <div class="data-card-actions">
          <a href="vets.php?edit=<?= (int) $v['id_veterinaire'] ?>"><?= t('edit') ?></a>
          <a href="vets.php?delete=<?= (int) $v['id_veterinaire'] ?>" onclick="return confirm('<?= t('confirm_delete_vet') ?>')"><?= t('delete') ?></a>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
