<?php
/**
 * $editing = null (add a new pet) or an array (edit that pet)
 */
$a = $editing ?? [];
$isEdit = $editing !== null;
?>
<details<?= $isEdit ? ' open' : '' ?>>
  <summary><?= $isEdit ? t('edit_pet') : t('add_new_pet') ?></summary>
  <form method="post" data-validate enctype="multipart/form-data">
    <?php if ($isEdit): ?>
      <input type="hidden" name="id" value="<?= (int) $a['id_animal'] ?>">
    <?php endif; ?>

    <div class="form-row">
      <label><?= t('field_name') ?>
        <input type="text" name="nom" required value="<?= htmlspecialchars($a['nom'] ?? '') ?>">
      </label>

      <label><?= t('type_label') ?>
        <select name="type" required>
          <option value=""><?= t('choose_option') ?></option>
          <?php foreach (AnimalModel::TYPES as $t): ?>
            <option value="<?= $t ?>" <?= ($a['type'] ?? '') === $t ? 'selected' : '' ?>><?= $t ?></option>
          <?php endforeach; ?>
        </select>
      </label>

      <label><?= t('field_breed') ?>
        <input type="text" name="race" value="<?= htmlspecialchars($a['race'] ?? '') ?>">
      </label>

      <label><?= t('field_age') ?>
        <input type="number" name="age" min="0" max="60" value="<?= htmlspecialchars((string) ($a['age'] ?? '')) ?>">
      </label>
    </div>

    <div class="form-row">
      <label><?= t('field_owner_name') ?>
        <input type="text" name="nom_proprietaire" required value="<?= htmlspecialchars($a['nom_proprietaire'] ?? '') ?>">
      </label>

      <label><?= t('field_owner_email') ?>
        <input type="email" name="email_proprietaire" value="<?= htmlspecialchars($a['email_proprietaire'] ?? '') ?>">
      </label>

      <label><?= t('field_owner_phone') ?>
        <input type="text" name="telephone_proprietaire" value="<?= htmlspecialchars($a['telephone_proprietaire'] ?? '') ?>">
      </label>
    </div>

    <div class="form-row">
      <label style="flex:1 1 100%"><?= t('notes_label') ?>
        <textarea name="notes" rows="2"><?= htmlspecialchars($a['notes'] ?? '') ?></textarea>
      </label>
    </div>

    <div class="form-row">
      <label><?= t('field_photo') ?> <small><?= t('photo_hint') ?></small>
        <input type="file" name="photo" accept="image/jpeg,image/png,image/webp,image/gif">
      </label>
      <?php if (!empty($a['photo'])): ?>
        <div class="current-photo">
          <img src="../<?= htmlspecialchars($a['photo']) ?>" alt="<?= htmlspecialchars($a['nom'] ?? '') ?>">
          <span><?= t('current_photo_hint') ?></span>
        </div>
      <?php endif; ?>
    </div>

    <div class="actions-inline">
      <button type="submit"><?= $isEdit ? t('save') : t('add_new_pet') ?></button>
      <?php if ($isEdit): ?>
        <a class="backlink" href="pets.php"><?= t('cancel') ?></a>
      <?php endif; ?>
    </div>
  </form>
</details>
