<div class="sc-page-head">
    <div>
        <h1>Gestion des participations</h1>
        <p class="sc-muted">Validez ou refusez les demandes d'inscription et filtrez les joueurs par match, niveau ou statut.</p>
    </div>
    <a href="index.php?r=back/teams" class="btn btn-primary">Générer les équipes équilibrées</a>
</div>

<section class="sc-card">
    <form method="get" action="index.php" class="sc-filter-grid">
        <input type="hidden" name="r" value="back/participations">
        <div class="sc-field">
            <label for="bp_q">Recherche joueur</label>
            <input type="text" id="bp_q" name="q" value="<?= e($filters['q'] ?? '') ?>" placeholder="Nom, prénom, email, téléphone...">
        </div>
        <div class="sc-field">
            <label for="bp_match">Match</label>
            <select id="bp_match" name="id_match">
                <option value="">Tous les matchs</option>
                <?php foreach ($matchs as $m): ?>
                    <option value="<?= (int)$m['id_match'] ?>" <?= (string)($filters['id_match'] ?? '') === (string)$m['id_match'] ? 'selected' : '' ?>>
                        #<?= (int)$m['id_match'] ?> &mdash; <?= e($m['sport']) ?> (<?= formatDateFr($m['date_match']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="sc-field">
            <label for="bp_statut">Statut</label>
            <select id="bp_statut" name="statut">
                <option value="">Tous</option>
                <?php foreach (($config['statuts_participation'] ?? []) as $k => $lbl): ?>
                    <option value="<?= e($k) ?>" <?= ($filters['statut'] ?? '') === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="sc-field">
            <label for="bp_niveau">Niveau</label>
            <select id="bp_niveau" name="niveau">
                <option value="">Tous</option>
                <?php foreach (($config['niveaux'] ?? []) as $k => $lbl): ?>
                    <option value="<?= e($k) ?>" <?= ($filters['niveau'] ?? '') === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="sc-filter-actions">
            <button type="submit" class="btn btn-primary">Filtrer</button>
            <a href="index.php?r=back/participations" class="btn btn-secondary">Réinitialiser</a>
        </div>
    </form>
</section>

<section class="sc-card">
    <div class="sc-table-responsive">
        <table class="sc-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Participant</th>
                    <th>Match &amp; Stade</th>
                    <th>Niveau</th>
                    <th>Date inscription</th>
                    <th>Statut</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($participations)): ?>
                    <tr><td colspan="7" class="sc-center">Aucune participation enregistrée.</td></tr>
                <?php else: ?>
                    <?php foreach ($participations as $p): ?>
                        <tr>
                            <td>#<?= (int)$p['id_participation'] ?></td>
                            <td>
                                <strong><?= e($p['prenom'] . ' ' . $p['nom']) ?></strong>
                                <div class="sc-subtext"><?= e($p['email']) ?> &bull; <?= e($p['telephone']) ?></div>
                            </td>
                            <td>
                                <strong>#<?= (int)$p['id_match'] ?> <?= e($p['sport']) ?></strong>
                                <div class="sc-subtext"><?= formatDateFr($p['date_match']) ?> &bull; <?= e($p['nom_stadium']) ?></div>
                            </td>
                            <td><?= e(niveauLabel((string)$p['niveau'], $config)) ?></td>
                            <td><?= formatDateTimeFr($p['date_inscription']) ?></td>
                            <td>
                                <span class="badge <?= statutParticipationBadgeClass((string)$p['statut']) ?>">
                                    <?= e(statutParticipationLabel((string)$p['statut'], $config)) ?>
                                </span>
                            </td>
                            <td class="sc-actions-cell">
                                <?php if ($p['statut'] !== 'acceptee'): ?>
                                    <form method="post" action="index.php?r=back/participations/status" class="sc-inline-form">
                                        <?= Csrf::inputField() ?>
                                        <input type="hidden" name="id_participation" value="<?= (int)$p['id_participation'] ?>">
                                        <input type="hidden" name="statut" value="acceptee">
                                        <button type="submit" class="btn btn-success btn-sm">Accepter</button>
                                    </form>
                                <?php endif; ?>

                                <?php if ($p['statut'] !== 'refusee'): ?>
                                    <form method="post" action="index.php?r=back/participations/status" class="sc-inline-form">
                                        <?= Csrf::inputField() ?>
                                        <input type="hidden" name="id_participation" value="<?= (int)$p['id_participation'] ?>">
                                        <input type="hidden" name="statut" value="refusee">
                                        <button type="submit" class="btn btn-warning btn-sm">Refuser</button>
                                    </form>
                                <?php endif; ?>

                                <form method="post" action="index.php?r=back/participations/delete" class="sc-inline-form" data-confirm="Supprimer la participation de <?= e($p['prenom'] . ' ' . $p['nom']) ?> ?">
                                    <?= Csrf::inputField() ?>
                                    <input type="hidden" name="id_participation" value="<?= (int)$p['id_participation'] ?>">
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
