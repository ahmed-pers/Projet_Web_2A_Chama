<div class="sc-page-head">
    <div>
        <h1>Matchs disponibles</h1>
        <p class="sc-muted">Filtrez les rencontres par sport, stade, date ou statut et rejoignez une partie.</p>
    </div>
    <a href="index.php?r=front/participations/create" class="btn btn-primary">+ S'inscrire à un match</a>
</div>

<section class="sc-card">
    <form method="get" action="index.php" class="sc-filter-grid">
        <input type="hidden" name="r" value="front/matchs">
        <div class="sc-field">
            <label for="f_q">Recherche</label>
            <input type="text" id="f_q" name="q" value="<?= e($filters['q'] ?? '') ?>" placeholder="Sport, stade, quartier...">
        </div>
        <div class="sc-field">
            <label for="f_sport">Sport</label>
            <select id="f_sport" name="sport">
                <option value="">Tous les sports</option>
                <?php foreach (($config['sports'] ?? []) as $sp): ?>
                    <option value="<?= e($sp) ?>" <?= ($filters['sport'] ?? '') === $sp ? 'selected' : '' ?>><?= e($sp) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="sc-field">
            <label for="f_stadium">Stade</label>
            <select id="f_stadium" name="id_stadium">
                <option value="">Tous les stades</option>
                <?php foreach ($stadiums as $st): ?>
                    <option value="<?= (int)$st['id_stadium'] ?>" <?= (string)($filters['id_stadium'] ?? '') === (string)$st['id_stadium'] ? 'selected' : '' ?>>
                        <?= e($st['nom_stadium']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="sc-field">
            <label for="f_date">Date</label>
            <input type="date" id="f_date" name="date_match" value="<?= e($filters['date_match'] ?? '') ?>">
        </div>
        <div class="sc-filter-actions">
            <button type="submit" class="btn btn-primary">Filtrer</button>
            <a href="index.php?r=front/matchs" class="btn btn-secondary">Réinitialiser</a>
        </div>
    </form>
</section>

<section class="sc-card">
    <?php if (empty($matchs)): ?>
        <div class="sc-empty">
            <p>Aucun match ne correspond à vos critères de recherche.</p>
        </div>
    <?php else: ?>
        <div class="sc-table-responsive">
            <table class="sc-table">
                <thead>
                    <tr>
                        <th>Match</th>
                        <th>Date &amp; Horaire</th>
                        <th>Stade &amp; Adresse</th>
                        <th>Places</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($matchs as $m): ?>
                        <?php $places = (int)$m['places_restantes']; ?>
                        <tr>
                            <td>
                                <strong><?= e($m['sport']) ?></strong>
                                <div class="sc-subtext">Match #<?= (int)$m['id_match'] ?></div>
                            </td>
                            <td>
                                <div><?= formatDateFr($m['date_match']) ?></div>
                                <div class="sc-subtext"><?= formatTimeHm($m['heure_debut']) ?> &ndash; <?= formatTimeHm($m['heure_fin']) ?></div>
                            </td>
                            <td>
                                <div><?= e($m['nom_stadium'] ?? 'À définir') ?></div>
                                <div class="sc-subtext"><?= e($m['adresse_stadium'] ?? '') ?></div>
                            </td>
                            <td>
                                <strong><?= (int)$m['inscrits_acceptes'] ?> / <?= (int)$m['nombre_joueurs'] ?></strong>
                                <div class="sc-subtext"><?= $places ?> place(s) restante(s)</div>
                            </td>
                            <td>
                                <span class="badge <?= statutMatchBadgeClass((string)$m['statut']) ?>">
                                    <?= e(statutMatchLabel((string)$m['statut'], $config)) ?>
                                </span>
                            </td>
                            <td class="sc-actions-cell">
                                <a href="index.php?r=front/matchs/show&id=<?= (int)$m['id_match'] ?>" class="btn btn-outline btn-sm">Détails</a>
                                <?php if ($places > 0 && $m['statut'] !== 'termine' && $m['statut'] !== 'complet'): ?>
                                    <a href="index.php?r=front/participations/create&id_match=<?= (int)$m['id_match'] ?>" class="btn btn-primary btn-sm">S'inscrire</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
