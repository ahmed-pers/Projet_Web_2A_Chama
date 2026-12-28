<div class="sc-page-head">
    <div>
        <h1>Gestion des matchs</h1>
        <p class="sc-muted">Créez, modifiez, filtrez et supervisez l'ensemble des rencontres sportives.</p>
    </div>
    <a href="index.php?r=back/matchs/create" class="btn btn-primary">+ Créer un match</a>
</div>

<section class="sc-card">
    <form method="get" action="index.php" class="sc-filter-grid">
        <input type="hidden" name="r" value="back/matchs">
        <div class="sc-field">
            <label for="bm_q">Recherche</label>
            <input type="text" id="bm_q" name="q" value="<?= e($filters['q'] ?? '') ?>" placeholder="Sport ou stade...">
        </div>
        <div class="sc-field">
            <label for="bm_sport">Sport</label>
            <select id="bm_sport" name="sport">
                <option value="">Tous</option>
                <?php foreach (($config['sports'] ?? []) as $sp): ?>
                    <option value="<?= e($sp) ?>" <?= ($filters['sport'] ?? '') === $sp ? 'selected' : '' ?>><?= e($sp) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="sc-field">
            <label for="bm_statut">Statut</label>
            <select id="bm_statut" name="statut">
                <option value="">Tous</option>
                <?php foreach (($config['statuts_match'] ?? []) as $k => $lbl): ?>
                    <option value="<?= e($k) ?>" <?= ($filters['statut'] ?? '') === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="sc-filter-actions">
            <button type="submit" class="btn btn-primary">Filtrer</button>
            <a href="index.php?r=back/matchs" class="btn btn-secondary">Réinitialiser</a>
        </div>
    </form>
</section>

<section class="sc-card">
    <div class="sc-table-responsive">
        <table class="sc-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Sport</th>
                    <th>Date &amp; Horaire</th>
                    <th>Stade</th>
                    <th>Inscrits</th>
                    <th>Statut</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($matchs)): ?>
                    <tr><td colspan="7" class="sc-center">Aucun match trouvé.</td></tr>
                <?php else: ?>
                    <?php foreach ($matchs as $m): ?>
                        <tr>
                            <td>#<?= (int)$m['id_match'] ?></td>
                            <td><strong><?= e($m['sport']) ?></strong></td>
                            <td>
                                <div><?= formatDateFr($m['date_match']) ?></div>
                                <div class="sc-subtext"><?= formatTimeHm($m['heure_debut']) ?> - <?= formatTimeHm($m['heure_fin']) ?></div>
                            </td>
                            <td><?= e($m['nom_stadium'] ?? 'Non défini') ?></td>
                            <td>
                                <strong><?= (int)$m['inscrits_acceptes'] ?> / <?= (int)$m['nombre_joueurs'] ?></strong>
                                <div class="sc-subtext"><?= (int)$m['inscrits_attente'] ?> en attente</div>
                            </td>
                            <td>
                                <span class="badge <?= statutMatchBadgeClass((string)$m['statut']) ?>">
                                    <?= e(statutMatchLabel((string)$m['statut'], $config)) ?>
                                </span>
                            </td>
                            <td class="sc-actions-cell">
                                <a href="index.php?r=back/participations&id_match=<?= (int)$m['id_match'] ?>" class="btn btn-outline btn-sm">Participants</a>
                                <a href="index.php?r=back/teams&id_match=<?= (int)$m['id_match'] ?>" class="btn btn-outline btn-sm">Équipes</a>
                                <a href="index.php?r=back/matchs/edit&id=<?= (int)$m['id_match'] ?>" class="btn btn-secondary btn-sm">Modifier</a>
                                <form method="post" action="index.php?r=back/matchs/delete" class="sc-inline-form" data-confirm="Supprimer définitivement le match #<?= (int)$m['id_match'] ?> et toutes ses participations ?">
                                    <?= Csrf::inputField() ?>
                                    <input type="hidden" name="id_match" value="<?= (int)$m['id_match'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">Supprimer</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
