<div class="sc-page-head">
    <div>
        <a href="index.php?r=back/matchs" class="sc-back-link">&larr; Retour à la liste des matchs</a>
        <h1>Créer un nouveau match</h1>
    </div>
</div>

<section class="sc-card">
    <form method="post" action="index.php?r=back/matchs/store" class="sc-form" data-validate="match" novalidate>
        <?= Csrf::inputField() ?>
        <div class="sc-form-grid">
            <div class="sc-field">
                <label for="sport">Sport *</label>
                <select id="sport" name="sport" required>
                    <option value="">-- Choisir un sport --</option>
                    <?php foreach (($config['sports'] ?? []) as $sp): ?>
                        <option value="<?= e($sp) ?>" <?= ($old['sport'] ?? '') === $sp ? 'selected' : '' ?>><?= e($sp) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if (!empty($errors['sport'])): ?><span class="sc-error"><?= e($errors['sport']) ?></span><?php endif; ?>
            </div>

            <div class="sc-field">
                <label for="id_stadium">Stade *</label>
                <select id="id_stadium" name="id_stadium" required>
                    <option value="">-- Choisir un stade --</option>
                    <?php foreach ($stadiums as $st): ?>
                        <option value="<?= (int)$st['id_stadium'] ?>" data-capacite="<?= (int)$st['capacite'] ?>" <?= (string)($old['id_stadium'] ?? '') === (string)$st['id_stadium'] ? 'selected' : '' ?>>
                            <?= e($st['nom_stadium']) ?> (Capacité : <?= (int)$st['capacite'] ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (!empty($errors['id_stadium'])): ?><span class="sc-error"><?= e($errors['id_stadium']) ?></span><?php endif; ?>
            </div>

            <div class="sc-field">
                <label for="date_match">Date du match *</label>
                <input type="date" id="date_match" name="date_match" value="<?= e($old['date_match'] ?? '') ?>" required>
                <?php if (!empty($errors['date_match'])): ?><span class="sc-error"><?= e($errors['date_match']) ?></span><?php endif; ?>
            </div>

            <div class="sc-field">
                <label for="nombre_joueurs">Nombre de joueurs requis *</label>
                <input type="number" id="nombre_joueurs" name="nombre_joueurs" min="2" max="100" value="<?= e($old['nombre_joueurs'] ?? '10') ?>" required>
                <?php if (!empty($errors['nombre_joueurs'])): ?><span class="sc-error"><?= e($errors['nombre_joueurs']) ?></span><?php endif; ?>
            </div>

            <div class="sc-field">
                <label for="heure_debut">Heure de début *</label>
                <input type="time" id="heure_debut" name="heure_debut" value="<?= e($old['heure_debut'] ?? '18:00') ?>" required>
                <?php if (!empty($errors['heure_debut'])): ?><span class="sc-error"><?= e($errors['heure_debut']) ?></span><?php endif; ?>
            </div>

            <div class="sc-field">
                <label for="heure_fin">Heure de fin *</label>
                <input type="time" id="heure_fin" name="heure_fin" value="<?= e($old['heure_fin'] ?? '19:30') ?>" required>
                <?php if (!empty($errors['heure_fin'])): ?><span class="sc-error"><?= e($errors['heure_fin']) ?></span><?php endif; ?>
            </div>
        </div>

        <div class="sc-form-actions">
            <button type="submit" class="btn btn-primary">Enregistrer le match</button>
            <a href="index.php?r=back/matchs" class="btn btn-secondary">Annuler</a>
        </div>
    </form>
</section>
