<div class="sc-page-head">
    <div>
        <h1>Tableau de bord &mdash; Smart Sport</h1>
        <p class="sc-muted">Supervision des matchs, validation des participations et gestion des stades.</p>
    </div>
    <div class="sc-btn-group">
        <a href="index.php?r=back/matchs/create" class="btn btn-primary">+ Nouveau match</a>
        <a href="index.php?r=back/stades/create" class="btn btn-secondary">+ Nouveau stade</a>
    </div>
</div>

<section class="sc-kpi-grid">
    <article class="sc-kpi-card">
        <span class="sc-kpi-label">Total des matchs</span>
        <strong class="sc-kpi-value"><?= (int)($matchStats['total'] ?? 0) ?></strong>
        <span class="sc-kpi-sub"><?= (int)($matchStats['a_venir'] ?? 0) ?> à venir &bull; <?= (int)($matchStats['complets'] ?? 0) ?> complet(s)</span>
    </article>
    <article class="sc-kpi-card">
        <span class="sc-kpi-label">Participations totales</span>
        <strong class="sc-kpi-value"><?= (int)($participationStats['total'] ?? 0) ?></strong>
        <span class="sc-kpi-sub"><?= (int)($participationStats['acceptees'] ?? 0) ?> acceptée(s)</span>
    </article>
    <article class="sc-kpi-card sc-kpi-accent">
        <span class="sc-kpi-label">En attente de validation</span>
        <strong class="sc-kpi-value sc-text-warning"><?= (int)($participationStats['en_attente'] ?? 0) ?></strong>
        <span class="sc-kpi-sub"><a href="index.php?r=back/participations&statut=en_attente">Traiter maintenant &rarr;</a></span>
    </article>
    <article class="sc-kpi-card">
        <span class="sc-kpi-label">Stades enregistrés</span>
        <strong class="sc-kpi-value"><?= (int)($stadiumCount ?? 0) ?></strong>
        <span class="sc-kpi-sub"><a href="index.php?r=back/stades">Gérer les stades &rarr;</a></span>
    </article>
</section>

<div class="sc-two-col">
    <section class="sc-card">
        <div class="sc-card-header">
            <h2>Derniers matchs</h2>
            <a href="index.php?r=back/matchs" class="btn btn-outline btn-sm">Gérer tout</a>
        </div>
        <div class="sc-table-responsive">
            <table class="sc-table">
                <thead>
                    <tr>
                        <th>Match</th>
                        <th>Date</th>
                        <th>Stade</th>
                        <th>Joueurs</th>
                        <th>Statut</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentMatchs as $m): ?>
                        <tr>
                            <td><strong>#<?= (int)$m['id_match'] ?> <?= e($m['sport']) ?></strong></td>
                            <td><?= formatDateFr($m['date_match']) ?></td>
                            <td><?= e($m['nom_stadium'] ?? '-') ?></td>
                            <td><?= (int)$m['inscrits_acceptes'] ?> / <?= (int)$m['nombre_joueurs'] ?></td>
                            <td><span class="badge <?= statutMatchBadgeClass((string)$m['statut']) ?>"><?= e(statutMatchLabel((string)$m['statut'], $config)) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="sc-card">
        <div class="sc-card-header">
            <h2>Dernières participations</h2>
            <a href="index.php?r=back/participations" class="btn btn-outline btn-sm">Gérer tout</a>
        </div>
        <div class="sc-table-responsive">
            <table class="sc-table">
                <thead>
                    <tr>
                        <th>Participant</th>
                        <th>Match</th>
                        <th>Niveau</th>
                        <th>Statut</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentParticipations as $p): ?>
                        <tr>
                            <td>
                                <strong><?= e($p['prenom'] . ' ' . $p['nom']) ?></strong>
                                <div class="sc-subtext"><?= e($p['email']) ?></div>
                            </td>
                            <td>#<?= (int)$p['id_match'] ?> (<?= e($p['sport']) ?>)</td>
                            <td><?= e(niveauLabel((string)$p['niveau'], $config)) ?></td>
                            <td><span class="badge <?= statutParticipationBadgeClass((string)$p['statut']) ?>"><?= e(statutParticipationLabel((string)$p['statut'], $config)) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
