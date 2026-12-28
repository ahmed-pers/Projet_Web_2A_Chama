<div class="sc-page-head">
    <div>
        <a href="index.php?r=front/matchs" class="sc-back-link">&larr; Retour aux matchs</a>
        <h1>Match #<?= (int)$match['id_match'] ?> &mdash; <?= e($match['sport']) ?></h1>
    </div>
    <?php if (!$isPast && (int)$match['places_restantes'] > 0 && $match['statut'] !== 'complet'): ?>
        <a href="index.php?r=front/participations/create&id_match=<?= (int)$match['id_match'] ?>" class="btn btn-primary">Rejoindre ce match</a>
    <?php endif; ?>
</div>

<div class="sc-two-col">
    <section class="sc-card">
        <h2>Informations générales</h2>
        <dl class="sc-dl">
            <dt>Discipline</dt>
            <dd><span class="sc-sport-tag"><?= e($match['sport']) ?></span></dd>

            <dt>Statut</dt>
            <dd><span class="badge <?= statutMatchBadgeClass((string)$match['statut']) ?>"><?= e(statutMatchLabel((string)$match['statut'], $config)) ?></span></dd>

            <dt>Date</dt>
            <dd><?= formatDateFr($match['date_match']) ?></dd>

            <dt>Créneau horaire</dt>
            <dd><?= formatTimeHm($match['heure_debut']) ?> &agrave; <?= formatTimeHm($match['heure_fin']) ?></dd>

            <dt>Stade</dt>
            <dd><?= e($match['nom_stadium'] ?? 'Non défini') ?></dd>

            <dt>Adresse</dt>
            <dd><?= e($match['adresse_stadium'] ?? '-') ?></dd>

            <dt>Effectif attendu</dt>
            <dd><?= (int)$match['inscrits_acceptes'] ?> accepté(s) / <?= (int)$match['nombre_joueurs'] ?> joueurs (<?= (int)$match['places_restantes'] ?> place(s) disponible(s))</dd>

            <dt>Capacité du stade</dt>
            <dd><?= (int)($match['capacite_stadium'] ?? 0) ?> places</dd>
        </dl>
    </section>

    <section class="sc-card">
        <h2>Participants validés (<?= count($participants) ?>)</h2>
        <?php if (empty($participants)): ?>
            <p class="sc-muted">Aucun joueur n'a encore été validé pour ce match. Soyez le premier à vous inscrire !</p>
        <?php else: ?>
            <div class="sc-table-responsive">
                <table class="sc-table">
                    <thead>
                        <tr>
                            <th>Joueur</th>
                            <th>Niveau</th>
                            <th>Statut</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($participants as $p): ?>
                            <tr>
                                <td><strong><?= e($p['prenom'] . ' ' . $p['nom']) ?></strong></td>
                                <td><?= e(niveauLabel((string)$p['niveau'], $config)) ?></td>
                                <td><span class="badge badge-success">Validé</span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>

<?php if (!empty($balancedTeams)): ?>
<section class="sc-card">
    <div class="sc-card-header">
        <div>
            <h2>Aperçu des équipes équilibrées</h2>
            <p class="sc-muted">Répartition automatique selon le niveau sportif des joueurs validés (Écart de niveau : <?= (int)$balancedTeams['diff'] ?> pt).</p>
        </div>
    </div>
    <div class="sc-two-col">
        <div class="sc-team-box">
            <h3>Équipe A <span class="badge badge-info">Score : <?= (int)$balancedTeams['score_a'] ?></span></h3>
            <ul class="sc-team-list">
                <?php foreach ($balancedTeams['team_a'] as $pl): ?>
                    <li>
                        <span><?= e($pl['prenom'] . ' ' . $pl['nom']) ?></span>
                        <small><?= e(niveauLabel((string)$pl['niveau'], $config)) ?></small>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
        <div class="sc-team-box">
            <h3>Équipe B <span class="badge badge-success">Score : <?= (int)$balancedTeams['score_b'] ?></span></h3>
            <ul class="sc-team-list">
                <?php foreach ($balancedTeams['team_b'] as $pl): ?>
                    <li>
                        <span><?= e($pl['prenom'] . ' ' . $pl['nom']) ?></span>
                        <small><?= e(niveauLabel((string)$pl['niveau'], $config)) ?></small>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
</section>
<?php endif; ?>
