<?php
/**
 * $editing = null (add a new pet) or an array (edit that pet)
 */
$a = $editing ?? [];
$isEdit = $editing !== null;
?>
<details<?= $isEdit ? ' open' : '' ?>>
  <summary><?= $isEdit ? 'Edit this pet' : 'Add a new pet' ?></summary>
  <form method="post" data-validate enctype="multipart/form-data">
    <?php if ($isEdit): ?>
      <input type="hidden" name="id" value="<?= (int) $a['id_animal'] ?>">
    <?php endif; ?>

    <div class="form-row">
      <label>Pet name
        <input type="text" name="nom" required value="<?= htmlspecialchars($a['nom'] ?? '') ?>">
      </label>

      <label>Type
        <select name="type" required>
          <option value="">-- choose --</option>
          <?php foreach (AnimalModel::TYPES as $t): ?>
            <option value="<?= $t ?>" <?= ($a['type'] ?? '') === $t ? 'selected' : '' ?>><?= $t ?></option>
          <?php endforeach; ?>
        </select>
      </label>

      <label>Breed
        <input type="text" name="race" value="<?= htmlspecialchars($a['race'] ?? '') ?>">
      </label>

      <label>Age
        <input type="number" name="age" min="0" max="60" value="<?= htmlspecialchars((string) ($a['age'] ?? '')) ?>">
      </label>
    </div>

    <div class="form-row">
      <label>Owner name
        <input type="text" name="nom_proprietaire" required value="<?= htmlspecialchars($a['nom_proprietaire'] ?? '') ?>">
      </label>

      <label>Owner email
        <input type="email" name="email_proprietaire" value="<?= htmlspecialchars($a['email_proprietaire'] ?? '') ?>">
      </label>

      <label>Owner phone
        <input type="text" name="telephone_proprietaire" value="<?= htmlspecialchars($a['telephone_proprietaire'] ?? '') ?>">
      </label>
    </div>

    <div class="form-row">
      <label style="flex:1 1 100%">Notes
        <textarea name="notes" rows="2"><?= htmlspecialchars($a['notes'] ?? '') ?></textarea>
      </label>
    </div>

    <div class="form-row">
      <label>Photo <small>(JPG/PNG/WEBP/GIF, max 3&nbsp;MB)</small>
        <input type="file" name="photo" accept="image/jpeg,image/png,image/webp,image/gif">
      </label>
      <?php if (!empty($a['photo'])): ?>
        <div class="current-photo">
          <img src="../<?= htmlspecialchars($a['photo']) ?>" alt="Current photo of <?= htmlspecialchars($a['nom'] ?? '') ?>">
          <span>Current photo &mdash; choose a new file to replace it</span>
        </div>
      <?php endif; ?>
    </div>

    <div class="actions-inline">
      <button type="submit"><?= $isEdit ? 'Save changes' : 'Add pet' ?></button>
      <?php if ($isEdit): ?>
        <a class="backlink" href="pets.php">Cancel</a>
      <?php endif; ?>
    </div>
  </form>
</details>
