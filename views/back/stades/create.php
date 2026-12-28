<div class="sc-page-head">
    <div>
        <a href="index.php?r=back/stades" class="sc-back-link">&larr; Retour aux stades</a>
        <h1>Ajouter un stade en Tunisie</h1>
    </div>
</div>

<section class="sc-card">
    <form method="post" action="index.php?r=back/stades/store" class="sc-form" data-validate="stadium" novalidate>
        <?= Csrf::inputField() ?>
        <div class="sc-form-grid">
            <div class="sc-field">
                <label for="nom_stadium">Nom du stade *</label>
                <input type="text" id="nom_stadium" name="nom_stadium" value="<?= e($old['nom_stadium'] ?? '') ?>" required maxlength="120" placeholder="Ex : Stade Taïeb Mhiri">
                <?php if (!empty($errors['nom_stadium'])): ?><span class="sc-error"><?= e($errors['nom_stadium']) ?></span><?php endif; ?>
            </div>

            <div class="sc-field">
                <label for="capacite">Capacité maximale (joueurs) *</label>
                <input type="number" id="capacite" name="capacite" min="2" max="500" value="<?= e((string)($old['capacite'] ?? '20')) ?>" required>
                <?php if (!empty($errors['capacite'])): ?><span class="sc-error"><?= e($errors['capacite']) ?></span><?php endif; ?>
            </div>

            <div class="sc-field">
                <label for="gouvernorat">Gouvernorat / Région *</label>
                <select id="gouvernorat" name="gouvernorat" required>
                    <option value="">-- Choisir un gouvernorat --</option>
                    <?php foreach ($gouvernorats as $govName => $coords): ?>
                        <option value="<?= e($govName) ?>" <?= ($old['gouvernorat'] ?? '') === $govName ? 'selected' : '' ?>>
                            <?= e($govName) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (!empty($errors['gouvernorat'])): ?><span class="sc-error"><?= e($errors['gouvernorat']) ?></span><?php endif; ?>
            </div>

            <div class="sc-field">
                <label for="ville">Ville *</label>
                <input type="text" id="ville" name="ville" value="<?= e($old['ville'] ?? '') ?>" required maxlength="100" placeholder="Ex : Sfax, Zarzis, El Menzah...">
                <?php if (!empty($errors['ville'])): ?><span class="sc-error"><?= e($errors['ville']) ?></span><?php endif; ?>
            </div>

            <div class="sc-field sc-field-full">
                <label for="adresse">Adresse complète *</label>
                <input type="text" id="adresse" name="adresse" value="<?= e($old['adresse'] ?? '') ?>" required maxlength="255" placeholder="Avenue, quartier, ville...">
                <?php if (!empty($errors['adresse'])): ?><span class="sc-error"><?= e($errors['adresse']) ?></span><?php endif; ?>
            </div>

            <div class="sc-field">
                <label for="latitude">Latitude GPS réelle (optionnel)</label>
                <input type="text" id="latitude" name="latitude" value="<?= e((string)($old['latitude'] ?? '')) ?>" placeholder="Ex : 36.839100">
                <?php if (!empty($errors['latitude'])): ?><span class="sc-error"><?= e($errors['latitude']) ?></span><?php endif; ?>
            </div>

            <div class="sc-field">
                <label for="longitude">Longitude GPS réelle (optionnel)</label>
                <input type="text" id="longitude" name="longitude" value="<?= e((string)($old['longitude'] ?? '')) ?>" placeholder="Ex : 10.184400">
                <?php if (!empty($errors['longitude'])): ?><span class="sc-error"><?= e($errors['longitude']) ?></span><?php endif; ?>
            </div>
        </div>

        <div class="sc-info-banner">
            Sélectionnez un gouvernorat pour centrer la carte ci-dessous, puis cliquez directement sur l'emplacement réel du stade pour relever ses coordonnées GPS exactes (ou saisissez-les manuellement).
        </div>

        <div
            id="adminStadiumPickerMap"
            class="sc-map-container sc-map-picker"
            data-gouvernorats="<?= e(json_encode($gouvernorats, JSON_UNESCAPED_UNICODE)) ?>"
        ></div>

        <div class="sc-form-actions">
            <button type="submit" class="btn btn-primary">Ajouter le stade</button>
            <a href="index.php?r=back/stades" class="btn btn-secondary">Annuler</a>
        </div>
    </form>
</section>
