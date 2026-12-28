<div class="sc-page-head">
    <div>
        <h1>Gestion des stades &mdash; Smart Stadium Locator</h1>
        <p class="sc-muted">Administrez les terrains par gouvernorat, ville et coordonnées GPS réelles.</p>
    </div>
    <a href="index.php?r=back/stades/create" class="btn btn-primary">+ Ajouter un stade</a>
</div>

<section class="sc-card">
    <form method="get" action="index.php" class="sc-filter-grid">
        <input type="hidden" name="r" value="back/stades">
        <div class="sc-field">
            <label for="bs_q">Recherche</label>
            <input type="text" id="bs_q" name="q" value="<?= e($filters['q'] ?? '') ?>" placeholder="Nom, ville ou adresse...">
        </div>
        <div class="sc-field">
            <label for="bs_gov">Gouvernorat / Région</label>
            <select id="bs_gov" name="gouvernorat">
                <option value="">Tous les gouvernorats</option>
                <?php foreach ($gouvernorats as $govName => $coords): ?>
                    <option value="<?= e($govName) ?>" <?= ($filters['gouvernorat'] ?? '') === $govName ? 'selected' : '' ?>>
                        <?= e($govName) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="sc-field">
            <label for="bs_ville">Ville</label>
            <select id="bs_ville" name="ville">
                <option value="">Toutes les villes</option>
                <?php foreach ($villes as $vName): ?>
                    <option value="<?= e($vName) ?>" <?= ($filters['ville'] ?? '') === $vName ? 'selected' : '' ?>>
                        <?= e($vName) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="sc-filter-actions">
            <button type="submit" class="btn btn-primary">Filtrer</button>
            <a href="index.php?r=back/stades" class="btn btn-secondary">Réinitialiser</a>
        </div>
    </form>
</section>

<section class="sc-card">
    <div class="sc-table-responsive">
        <table class="sc-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nom du stade</th>
                    <th>Gouvernorat &amp; Ville</th>
                    <th>Adresse</th>
                    <th>GPS (Lat, Lng)</th>
                    <th>Capacité</th>
                    <th>Matchs liés</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($stadiums)): ?>
                    <tr><td colspan="8" class="sc-center">Aucun stade enregistré.</td></tr>
                <?php else: ?>
                    <?php foreach ($stadiums as $st): ?>
                        <tr>
                            <td>#<?= (int)$st['id_stadium'] ?></td>
                            <td><strong><?= e($st['nom_stadium']) ?></strong></td>
                            <td>
                                <div><strong><?= e($st['gouvernorat'] ?? 'Non défini') ?></strong></div>
                                <div class="sc-subtext"><?= e($st['ville'] ?? '-') ?></div>
                            </td>
                            <td><?= e($st['adresse']) ?></td>
                            <td>
                                <?php if ($st['latitude'] !== null && $st['longitude'] !== null): ?>
                                    <span class="badge badge-success"><?= e((string)$st['latitude']) ?>, <?= e((string)$st['longitude']) ?></span>
                                <?php else: ?>
                                    <span class="badge badge-warning">Non renseigné</span>
                                <?php endif; ?>
                            </td>
                            <td><span class="badge badge-info"><?= (int)$st['capacite'] ?> places</span></td>
                            <td><?= (int)$st['total_matchs'] ?> match(s)</td>
                            <td class="sc-actions-cell">
                                <a href="index.php?r=back/stades/edit&id=<?= (int)$st['id_stadium'] ?>" class="btn btn-secondary btn-sm">Modifier</a>
                                <form method="post" action="index.php?r=back/stades/delete" class="sc-inline-form" data-confirm="Supprimer le stade « <?= e($st['nom_stadium']) ?> » ?">
                                    <?= Csrf::inputField() ?>
                                    <input type="hidden" name="id_stadium" value="<?= (int)$st['id_stadium'] ?>">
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
