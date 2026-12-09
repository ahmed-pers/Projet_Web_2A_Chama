<?php
$isEdit = $editing !== null;
$r = array_merge($editing ?? [], $old ?? []);
?>
<details<?= $isEdit || !empty($errors) ? ' open' : '' ?>>
  <summary><?= $isEdit ? t('edit_appt') : t('add_new_appt') ?></summary>
  <form method="post" novalidate>
    <?php if ($isEdit): ?>
      <input type="hidden" name="id" value="<?= (int) $editing['id_rdv'] ?>">
    <?php endif; ?>

    <div class="form-row">
      <label<?= fieldClass($errors, 'id_animal') ?>><?= t('field_pet') ?>
        <select name="id_animal">
          <option value=""><?= t('choose_option') ?></option>
          <?php foreach ($animalList as $animal): ?>
            <option value="<?= (int) $animal['id_animal'] ?>"<?= (string) ($r['id_animal'] ?? '') === (string) $animal['id_animal'] ? ' selected' : '' ?>><?= htmlspecialchars($animal['nom']) ?> (<?= htmlspecialchars($animal['nom_proprietaire']) ?>)</option>
          <?php endforeach; ?>
        </select>
        <?= fieldError($errors, 'id_animal') ?>
      </label>

      <label<?= fieldClass($errors, 'id_veterinaire') ?>><?= t('field_vet') ?>
        <select name="id_veterinaire">
          <option value=""><?= t('choose_option') ?></option>
          <?php foreach ($vetList as $vet): ?>
            <option value="<?= (int) $vet['id_veterinaire'] ?>"<?= (string) ($r['id_veterinaire'] ?? '') === (string) $vet['id_veterinaire'] ? ' selected' : '' ?>><?= htmlspecialchars($vet['nom']) ?> - <?= htmlspecialchars($vet['specialite']) ?></option>
          <?php endforeach; ?>
        </select>
        <?= fieldError($errors, 'id_veterinaire') ?>
      </label>

      <label<?= fieldClass($errors, 'date_rdv') ?>><?= t('field_date') ?>
        <input type="date" name="date_rdv" value="<?= htmlspecialchars((string) ($r['date_rdv'] ?? '')) ?>">
        <?= fieldError($errors, 'date_rdv') ?>
      </label>

      <label<?= fieldClass($errors, 'heure') ?>><?= t('field_time') ?>
        <input type="time" name="heure" value="<?= htmlspecialchars((string) ($r['heure'] ?? '')) ?>">
        <?= fieldError($errors, 'heure') ?>
      </label>
    </div>

    <div class="form-row">
      <label class="field-wide<?= isset($errors['motif']) ? ' has-error' : '' ?>"><?= t('field_reason') ?>
        <input type="text" name="motif" value="<?= htmlspecialchars((string) ($r['motif'] ?? '')) ?>">
        <?= fieldError($errors, 'motif') ?>
      </label>

      <?php if ($isEdit): ?>
        <label<?= fieldClass($errors, 'statut') ?>><?= t('field_status') ?>
          <select name="statut">
            <?php foreach (RendezVousModel::STATUTS as $statut): ?>
              <option value="<?= $statut ?>"<?= ($r['statut'] ?? '') === $statut ? ' selected' : '' ?>><?= t('status_' . $statut) ?></option>
            <?php endforeach; ?>
          </select>
          <?= fieldError($errors, 'statut') ?>
        </label>
      <?php endif; ?>
    </div>

    <div class="actions-inline">
      <button type="submit"><?= $isEdit ? t('save') : t('add_new_appt') ?></button>
      <?php if ($isEdit): ?>
        <a class="backlink" href="appointments.php"><?= t('cancel') ?></a>
      <?php endif; ?>
    </div>
  </form>
</details>
