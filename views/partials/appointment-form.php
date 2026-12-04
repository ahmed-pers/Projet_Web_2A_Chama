<?php
/** $editing = null (new appointment) or an array (edit), $animalList, $vetList */
$r = $editing ?? [];
$isEdit = $editing !== null;
?>
<details<?= $isEdit ? ' open' : '' ?>>
  <summary><?= $isEdit ? 'Edit this appointment' : 'Book a new appointment' ?></summary>
  <form method="post" data-validate>
    <?php if ($isEdit): ?>
      <input type="hidden" name="id" value="<?= (int) $r['id_rdv'] ?>">
    <?php endif; ?>

    <div class="form-row">
      <label>Pet
        <select name="id_animal" required>
          <option value="">-- choose --</option>
          <?php foreach ($animalList as $a): ?>
            <option value="<?= (int) $a['id_animal'] ?>" <?= (int) ($r['id_animal'] ?? 0) === (int) $a['id_animal'] ? 'selected' : '' ?>>
              <?= htmlspecialchars($a['nom']) ?> (<?= htmlspecialchars($a['nom_proprietaire']) ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </label>

      <label>Veterinarian
        <select name="id_veterinaire" required>
          <option value="">-- choose --</option>
          <?php foreach ($vetList as $v): ?>
            <option value="<?= (int) $v['id_veterinaire'] ?>" <?= (int) ($r['id_veterinaire'] ?? 0) === (int) $v['id_veterinaire'] ? 'selected' : '' ?>>
              <?= htmlspecialchars($v['nom']) ?> - <?= htmlspecialchars($v['specialite']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </label>

      <label>Date
        <input type="date" name="date_rdv" required value="<?= htmlspecialchars($r['date_rdv'] ?? '') ?>">
      </label>

      <label>Time
        <input type="time" name="heure" required value="<?= htmlspecialchars($r['heure'] ?? '') ?>">
      </label>
    </div>

    <div class="form-row">
      <label style="flex:1 1 300px">Reason
        <input type="text" name="motif" required value="<?= htmlspecialchars($r['motif'] ?? '') ?>">
      </label>

      <?php if ($isEdit): ?>
        <label>Status
          <select name="statut">
            <?php foreach (RendezVousModel::STATUTS as $s): ?>
              <option value="<?= $s ?>" <?= ($r['statut'] ?? '') === $s ? 'selected' : '' ?>><?= $s ?></option>
            <?php endforeach; ?>
          </select>
        </label>
      <?php endif; ?>
    </div>

    <div class="actions-inline">
      <button type="submit"><?= $isEdit ? 'Save changes' : 'Book appointment' ?></button>
      <?php if ($isEdit): ?>
        <a class="backlink" href="appointments.php">Cancel</a>
      <?php endif; ?>
    </div>
  </form>
</details>
