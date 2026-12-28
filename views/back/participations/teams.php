<div class="sc-page-head">
    <div>
        <h1>Générateur d'équipes équilibrées</h1>
        <p class="sc-muted">Répartition automatique en deux équipes homogènes selon le niveau technique des joueurs.</p>
    </div>
</div>

<section class="sc-card">
    <form method="get" action="index.php" class="sc-filter-grid">
        <input type="hidden" name="r" value="back/teams">
        <div class="sc-field">
            <label for="tm_match">Sélectionner un match</label>
            <select id="tm_match" name="id_match">
                <?php foreach ($matchs as $m): ?>
                    <option value="<?= (int)$m['id_match'] ?>" <?= ($selectedMatch && (int)$selectedMatch['id_match'] === (int)$m['id_match']) ? 'selected' : '' ?>>
                        #<?= (int)$m['id_match'] ?> &mdash; <?= e($m['sport']) ?> (<?= formatDateFr($m['date_match']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="sc-field sc-checkbox-field">
            <label>
                <input type="checkbox" name="include_pending" value="1" <?= !empty($includePending) ? 'checked' : '' ?>>
                Inclure aussi les joueurs « En attente »
            </label>
        </div>
        <div class="sc-filter-actions">
            <button type="submit" class="btn btn-primary">Calculer les équipes</button>
        </div>
    </form>
</section>

<?php if ($selectedMatch): ?>
<section class="sc-card">
    <div class="sc-card-header">
        <div>
            <h2>Match #<?= (int)$selectedMatch['id_match'] ?> &mdash; <?= e($selectedMatch['sport']) ?></h2>
            <p class="sc-muted"><?= formatDateFr($selectedMatch['date_match']) ?> &bull; <?= e($selectedMatch['nom_stadium'] ?? 'Stade') ?> &bull; <?= count($participants) ?> joueur(s) retenu(s)</p>
        </div>
        <?php if ($teamsResult): ?>
            <span class="badge badge-info">Écart de puissance : <?= (int)$teamsResult['diff'] ?> pt(s)</span>
        <?php endif; ?>
    </div>

    <?php if (!$teamsResult): ?>
        <div class="sc-empty">
            <p>Il faut au moins 2 participants pour générer deux équipes équilibrées.</p>
        </div>
    <?php else: ?>
        <div class="sc-two-col">
            <div class="sc-team-box">
                <h3>Équipe A <span class="badge badge-info">Total : <?= (int)$teamsResult['score_a'] ?> pts (<?= count($teamsResult['team_a']) ?> joueurs)</span></h3>
                <ul class="sc-team-list">
                    <?php foreach ($teamsResult['team_a'] as $pl): ?>
                        <li>
                            <div>
                                <strong><?= e($pl['prenom'] . ' ' . $pl['nom']) ?></strong>
                                <div class="sc-subtext"><?= e($pl['email']) ?></div>
                            </div>
                            <span class="badge badge-info"><?= e(niveauLabel((string)$pl['niveau'], $config)) ?> (<?= (int)$pl['poids_niveau'] ?>)</span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <div class="sc-team-box">
                <h3>Équipe B <span class="badge badge-success">Total : <?= (int)$teamsResult['score_b'] ?> pts (<?= count($teamsResult['team_b']) ?> joueurs)</span></h3>
                <ul class="sc-team-list">
                    <?php foreach ($teamsResult['team_b'] as $pl): ?>
                        <li>
                            <div>
                                <strong><?= e($pl['prenom'] . ' ' . $pl['nom']) ?></strong>
                                <div class="sc-subtext"><?= e($pl['email']) ?></div>
                            </div>
                            <span class="badge badge-success"><?= e(niveauLabel((string)$pl['niveau'], $config)) ?> (<?= (int)$pl['poids_niveau'] ?>)</span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    <?php endif; ?>
</section>
<?php endif; ?>
