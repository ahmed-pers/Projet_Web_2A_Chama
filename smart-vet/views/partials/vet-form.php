<?php
$isEdit = $editing !== null;
$v = array_merge($editing ?? [], $old ?? []);
?>
<details<?= $isEdit || !empty($errors) ? ' open' : '' ?>>
  <summary><?= $isEdit ? t('edit_vet') : t('add_new_vet') ?></summary>
  <form method="post" enctype="multipart/form-data" novalidate>
    <?php if ($isEdit): ?>
      <input type="hidden" name="id" value="<?= (int) $editing['id_veterinaire'] ?>">
    <?php endif; ?>

    <div class="form-row">
      <label<?= fieldClass($errors, 'nom') ?>><?= t('field_name') ?>
        <input type="text" name="nom" value="<?= htmlspecialchars((string) ($v['nom'] ?? '')) ?>">
        <?= fieldError($errors, 'nom') ?>
      </label>

      <label<?= fieldClass($errors, 'specialite') ?>><?= t('specialty_label') ?>
        <select name="specialite">
          <option value=""><?= t('choose_option') ?></option>
          <?php foreach (VeterinaireModel::SPECIALITES as $specialite): ?>
            <option value="<?= $specialite ?>"<?= ($v['specialite'] ?? '') === $specialite ? ' selected' : '' ?>><?= $specialite ?></option>
          <?php endforeach; ?>
        </select>
        <?= fieldError($errors, 'specialite') ?>
      </label>

      <label<?= fieldClass($errors, 'id_ville') ?>><?= t('city_label') ?>
        <select name="id_ville">
          <option value=""><?= t('choose_option') ?></option>
          <?php foreach ($villes as $ville): ?>
            <option value="<?= (int) $ville['id_ville'] ?>"<?= (string) ($v['id_ville'] ?? '') === (string) $ville['id_ville'] ? ' selected' : '' ?>><?= htmlspecialchars($ville['nom_ville']) ?></option>
          <?php endforeach; ?>
        </select>
        <?= fieldError($errors, 'id_ville') ?>
      </label>

      <label<?= fieldClass($errors, 'telephone') ?>><?= t('phone_label') ?>
        <input type="text" name="telephone" value="<?= htmlspecialchars((string) ($v['telephone'] ?? '')) ?>">
        <?= fieldError($errors, 'telephone') ?>
      </label>

      <label<?= fieldClass($errors, 'email') ?>><?= t('email_label') ?>
        <input type="text" name="email" value="<?= htmlspecialchars((string) ($v['email'] ?? '')) ?>">
        <?= fieldError($errors, 'email') ?>
      </label>
    </div>

    <div class="form-row">
      <label<?= fieldClass($errors, 'photo') ?>><?= t('field_photo') ?> <small><?= t('photo_hint') ?></small>
        <input type="file" name="photo">
        <?= fieldError($errors, 'photo') ?>
      </label>
      <?php if (!empty($editing['photo'])): ?>
        <div class="current-photo">
          <img src="../<?= htmlspecialchars($editing['photo']) ?>" alt="<?= htmlspecialchars($editing['nom']) ?>">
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
