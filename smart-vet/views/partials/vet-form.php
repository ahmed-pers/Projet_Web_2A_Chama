<?php
$v = $editing ?? [];
$isEdit = $editing !== null;
?>
<details<?= $isEdit ? ' open' : '' ?>>
  <summary><?= $isEdit ? t('edit_vet') : t('add_new_vet') ?></summary>
  <form method="post" data-validate enctype="multipart/form-data">
    <?php if ($isEdit): ?>
      <input type="hidden" name="id" value="<?= (int) $v['id_veterinaire'] ?>">
    <?php endif; ?>

    <div class="form-row">
      <label><?= t('field_name') ?>
        <input type="text" name="nom" required value="<?= htmlspecialchars($v['nom'] ?? '') ?>">
      </label>

      <label><?= t('specialty_label') ?>
        <select name="specialite" required>
          <option value=""><?= t('choose_option') ?></option>
          <?php foreach (VeterinaireModel::SPECIALITES as $s): ?>
            <option value="<?= $s ?>" <?= ($v['specialite'] ?? '') === $s ? 'selected' : '' ?>><?= $s ?></option>
          <?php endforeach; ?>
        </select>
      </label>

      <label><?= t('city_label') ?>
        <select name="id_ville" required>
          <option value=""><?= t('choose_option') ?></option>
          <?php foreach ($villes as $ville): ?>
            <option value="<?= (int) $ville['id_ville'] ?>" <?= (int) ($v['id_ville'] ?? 0) === (int) $ville['id_ville'] ? 'selected' : '' ?>>
              <?= htmlspecialchars($ville['nom_ville']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </label>

      <label><?= t('phone_label') ?>
        <input type="text" name="telephone" value="<?= htmlspecialchars($v['telephone'] ?? '') ?>">
      </label>

      <label><?= t('email_label') ?>
        <input type="email" name="email" value="<?= htmlspecialchars($v['email'] ?? '') ?>">
      </label>
    </div>

    <div class="form-row">
      <label><?= t('field_photo') ?> <small><?= t('photo_hint') ?></small>
        <input type="file" name="photo" accept="image/jpeg,image/png,image/webp,image/gif">
      </label>
      <?php if (!empty($v['photo'])): ?>
        <div class="current-photo">
          <img src="../<?= htmlspecialchars($v['photo']) ?>" alt="<?= htmlspecialchars($v['nom'] ?? '') ?>">
          <span><?= t('current_photo_hint') ?></span>
        </div>
      <?php endif; ?>
    </div>

    <div class="actions-inline">
      <button type="submit"><?= $isEdit ? t('save') : t('add_new_vet') ?></button>
      <?php if ($isEdit): ?>
        <a class="backlink" href="vets.php"><?= t('cancel') ?></a>
      <?php endif; ?>
    </div>
  </form>
</details>
