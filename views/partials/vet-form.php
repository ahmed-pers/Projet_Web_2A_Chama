<?php
$v = $editing ?? [];
$isEdit = $editing !== null;
?>
<details<?= $isEdit ? ' open' : '' ?>>
  <summary><?= $isEdit ? 'Edit this veterinarian' : 'Add a new veterinarian' ?></summary>
  <form method="post" data-validate enctype="multipart/form-data">
    <?php if ($isEdit): ?>
      <input type="hidden" name="id" value="<?= (int) $v['id_veterinaire'] ?>">
    <?php endif; ?>

    <div class="form-row">
      <label>Name
        <input type="text" name="nom" required value="<?= htmlspecialchars($v['nom'] ?? '') ?>">
      </label>

      <label>Specialty
        <select name="specialite" required>
          <option value="">-- choose --</option>
          <?php foreach (VeterinaireModel::SPECIALITES as $s): ?>
            <option value="<?= $s ?>" <?= ($v['specialite'] ?? '') === $s ? 'selected' : '' ?>><?= $s ?></option>
          <?php endforeach; ?>
        </select>
      </label>

      <label>City
        <select name="id_ville" required>
          <option value="">-- choose --</option>
          <?php foreach ($villes as $ville): ?>
            <option value="<?= (int) $ville['id_ville'] ?>" <?= (int) ($v['id_ville'] ?? 0) === (int) $ville['id_ville'] ? 'selected' : '' ?>>
              <?= htmlspecialchars($ville['nom_ville']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </label>

      <label>Phone
        <input type="text" name="telephone" value="<?= htmlspecialchars($v['telephone'] ?? '') ?>">
      </label>

      <label>Email
        <input type="email" name="email" value="<?= htmlspecialchars($v['email'] ?? '') ?>">
      </label>
    </div>

    <div class="form-row">
      <label>Photo <small>(JPG/PNG/WEBP/GIF, max 3&nbsp;MB)</small>
        <input type="file" name="photo" accept="image/jpeg,image/png,image/webp,image/gif">
      </label>
      <?php if (!empty($v['photo'])): ?>
        <div class="current-photo">
          <img src="../<?= htmlspecialchars($v['photo']) ?>" alt="Current photo of <?= htmlspecialchars($v['nom'] ?? '') ?>">
          <span>Current photo &mdash; choose a new file to replace it</span>
        </div>
      <?php endif; ?>
    </div>

    <div class="actions-inline">
      <button type="submit"><?= $isEdit ? 'Save changes' : 'Add veterinarian' ?></button>
      <?php if ($isEdit): ?>
        <a class="backlink" href="vets.php">Cancel</a>
      <?php endif; ?>
    </div>
  </form>
</details>
