<div class="sc-page-head">
    <div>
        <h1>Inscription à un match</h1>
        <p class="sc-muted">Renseignez vos informations et choisissez votre niveau pour rejoindre une rencontre.</p>
    </div>
    <a href="index.php?r=front/participations/status" class="btn btn-outline">Consulter mon statut</a>
</div>

<section class="sc-card">
    <form method="post" action="index.php?r=front/participations/store" class="sc-form" data-validate="participation" novalidate>
        <?= Csrf::inputField() ?>

        <div class="sc-form-grid">
            <div class="sc-field sc-field-full">
                <label for="id_match">Match choisi *</label>
                <select id="id_match" name="id_match" required>
                    <option value="">-- Sélectionnez un match disponible --</option>
                    <?php foreach ($matchs as $m): ?>
                        <?php
                            $places = (int)$m['places_restantes'];
                            $disabled = ($places <= 0 || $m['statut'] === 'complet') ? 'disabled' : '';
                            $selected = ((int)($old['id_match'] ?? $selectedMatchId ?? 0) === (int)$m['id_match']) ? 'selected' : '';
                        ?>
                        <option
                            value="<?= (int)$m['id_match'] ?>"
                            data-sport="<?= e($m['sport']) ?>"
                            data-stadium="<?= e($m['nom_stadium'] ?? 'À définir') ?>"
                            data-stadium-id="<?= (int)($m['id_stadium'] ?? 0) ?>"
                            data-places="<?= $places ?>"
                            <?= $selected ?> <?= $disabled ?>
                        >
                            #<?= (int)$m['id_match'] ?> &mdash; <?= e($m['sport']) ?> | <?= formatDateFr($m['date_match']) ?> (<?= formatTimeHm($m['heure_debut']) ?>) | <?= e($m['nom_stadium'] ?? 'Stade') ?> (<?= $places ?> place(s))
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (!empty($errors['id_match'])): ?><span class="sc-error"><?= e($errors['id_match']) ?></span><?php endif; ?>
            </div>

            <div class="sc-field" id="stadiumFallbackWrap" hidden>
                <label for="id_stadium">Stade souhaité *</label>
                <select id="id_stadium" name="id_stadium">
                    <option value="">-- Choisir un stade --</option>
                    <?php foreach ($stadiums as $st): ?>
                        <option value="<?= (int)$st['id_stadium'] ?>" <?= (string)($old['id_stadium'] ?? '') === (string)$st['id_stadium'] ? 'selected' : '' ?>>
                            <?= e($st['nom_stadium']) ?> (Capacité : <?= (int)$st['capacite'] ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (!empty($errors['id_stadium'])): ?><span class="sc-error"><?= e($errors['id_stadium']) ?></span><?php endif; ?>
            </div>

            <div class="sc-field">
                <label for="sport_display">Discipline sportive</label>
                <input type="text" id="sport_display" name="sport" value="<?= e($old['sport'] ?? '') ?>" readonly placeholder="Sélectionnée automatiquement selon le match">
            </div>

            <div class="sc-field">
                <label for="niveau">Votre niveau sportif *</label>
                <select id="niveau" name="niveau" required>
                    <?php foreach (($config['niveaux'] ?? []) as $key => $label): ?>
                        <option value="<?= e($key) ?>" <?= ($old['niveau'] ?? 'intermediaire') === $key ? 'selected' : '' ?>>
                            <?= e($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (!empty($errors['niveau'])): ?><span class="sc-error"><?= e($errors['niveau']) ?></span><?php endif; ?>
            </div>

            <div class="sc-field">
                <label for="nom">Nom *</label>
                <input type="text" id="nom" name="nom" value="<?= e($old['nom'] ?? '') ?>" required maxlength="80" placeholder="Ex : Ben Ali">
                <?php if (!empty($errors['nom'])): ?><span class="sc-error"><?= e($errors['nom']) ?></span><?php endif; ?>
            </div>

            <div class="sc-field">
                <label for="prenom">Prénom *</label>
                <input type="text" id="prenom" name="prenom" value="<?= e($old['prenom'] ?? '') ?>" required maxlength="80" placeholder="Ex : Karim">
                <?php if (!empty($errors['prenom'])): ?><span class="sc-error"><?= e($errors['prenom']) ?></span><?php endif; ?>
            </div>

            <div class="sc-field">
                <label for="email">Adresse email *</label>
                <input type="email" id="email" name="email" value="<?= e($old['email'] ?? '') ?>" required maxlength="150" placeholder="exemple@esprit.tn">
                <?php if (!empty($errors['email'])): ?><span class="sc-error"><?= e($errors['email']) ?></span><?php endif; ?>
            </div>

            <div class="sc-field">
                <label for="telephone">Téléphone *</label>
                <input type="tel" id="telephone" name="telephone" value="<?= e($old['telephone'] ?? '') ?>" required maxlength="30" placeholder="+216 20 000 000">
                <?php if (!empty($errors['telephone'])): ?><span class="sc-error"><?= e($errors['telephone']) ?></span><?php endif; ?>
            </div>
        </div>

        <div id="matchPreviewBanner" class="sc-info-banner" hidden></div>

        <div class="sc-form-actions">
            <button type="submit" class="btn btn-primary">Valider mon inscription</button>
            <a href="index.php?r=front/matchs" class="btn btn-secondary">Annuler</a>
        </div>
    </form>
</section>
