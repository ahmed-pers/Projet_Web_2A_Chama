<?php
$isEdit = $editing !== null;
$a = array_merge($editing ?? [], $old ?? []);
?>
<details<?= $isEdit || !empty($errors) ? ' open' : '' ?>>
  <summary><?= $isEdit ? t('edit_pet') : t('add_new_pet') ?></summary>
  <form method="post" enctype="multipart/form-data" novalidate>
    <?php if ($isEdit): ?>
      <input type="hidden" name="id" value="<?= (int) $editing['id_animal'] ?>">
    <?php endif; ?>

    <div class="form-row">
      <label<?= fieldClass($errors, 'nom') ?>><?= t('field_name') ?>
        <input type="text" name="nom" value="<?= htmlspecialchars((string) ($a['nom'] ?? '')) ?>">
        <?= fieldError($errors, 'nom') ?>
      </label>

      <label<?= fieldClass($errors, 'type') ?>><?= t('type_label') ?>
        <select name="type">
          <option value=""><?= t('choose_option') ?></option>
          <?php foreach (AnimalModel::TYPES as $type): ?>
            <option value="<?= $type ?>"<?= ($a['type'] ?? '') === $type ? ' selected' : '' ?>><?= $type ?></option>
          <?php endforeach; ?>
        </select>
        <?= fieldError($errors, 'type') ?>
      </label>

      <label<?= fieldClass($errors, 'race') ?>><?= t('field_breed') ?>
        <input type="text" name="race" value="<?= htmlspecialchars((string) ($a['race'] ?? '')) ?>">
        <?= fieldError($errors, 'race') ?>
      </label>

      <label<?= fieldClass($errors, 'age') ?>><?= t('field_age') ?>
        <input type="text" name="age" value="<?= htmlspecialchars((string) ($a['age'] ?? '')) ?>">
        <?= fieldError($errors, 'age') ?>
      </label>
    </div>

    <div class="form-row">
      <label<?= fieldClass($errors, 'nom_proprietaire') ?>><?= t('field_owner_name') ?>
        <input type="text" name="nom_proprietaire" value="<?= htmlspecialchars((string) ($a['nom_proprietaire'] ?? '')) ?>">
        <?= fieldError($errors, 'nom_proprietaire') ?>
      </label>

      <label<?= fieldClass($errors, 'email_proprietaire') ?>><?= t('field_owner_email') ?>
        <input type="text" name="email_proprietaire" value="<?= htmlspecialchars((string) ($a['email_proprietaire'] ?? '')) ?>">
        <?= fieldError($errors, 'email_proprietaire') ?>
      </label>

      <label<?= fieldClass($errors, 'telephone_proprietaire') ?>><?= t('field_owner_phone') ?>
        <input type="text" name="telephone_proprietaire" value="<?= htmlspecialchars((string) ($a['telephone_proprietaire'] ?? '')) ?>">
        <?= fieldError($errors, 'telephone_proprietaire') ?>
      </label>
    </div>

    <div class="form-row">
      <label class="field-full<?= isset($errors['notes']) ? ' has-error' : '' ?>"><?= t('notes_label') ?>
        <textarea name="notes" rows="2"><?= htmlspecialchars((string) ($a['notes'] ?? '')) ?></textarea>
        <?= fieldError($errors, 'notes') ?>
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
      <button type="submit"><?= $isEdit ? t('save') : t('add_new_pet') ?></button>
      <?php if ($isEdit): ?>
        <a class="backlink" href="pets.php"><?= t('cancel') ?></a>
      <?php endif; ?>
    </div>
  </form>
</details>
