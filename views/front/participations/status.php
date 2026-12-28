<div class="sc-page-head">
    <div>
        <h1>Suivi de mes participations</h1>
        <p class="sc-muted">Saisissez l'adresse email utilisée lors de votre inscription pour vérifier le statut de vos demandes.</p>
    </div>
    <a href="index.php?r=front/participations/create" class="btn btn-primary">+ Nouvelle inscription</a>
</div>

<section class="sc-card">
    <form method="get" action="index.php" class="sc-inline-search">
        <input type="hidden" name="r" value="front/participations/status">
        <input type="email" name="email" value="<?= e($email ?? '') ?>" required placeholder="Entrez votre adresse email (ex : karim.benali@esprit.tn)">
        <button type="submit" class="btn btn-primary">Vérifier mon statut</button>
    </form>
</section>

<?php if (!empty($email)): ?>
<section class="sc-card">
    <h2>Résultats pour <?= e($email) ?></h2>
    <?php if (empty($participations)): ?>
        <div class="sc-empty">
            <p>Aucune participation trouvée pour cette adresse email.</p>
        </div>
    <?php else: ?>
        <div class="sc-table-responsive">
            <table class="sc-table">
                <thead>
                    <tr>
                        <th>N°</th>
                        <th>Match &amp; Sport</th>
                        <th>Date &amp; Heure</th>
                        <th>Stade</th>
                        <th>Niveau</th>
                        <th>Inscrit le</th>
                        <th>Statut</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($participations as $p): ?>
                        <tr>
                            <td>#<?= (int)$p['id_participation'] ?></td>
                            <td>
                                <strong><?= e($p['sport']) ?></strong>
                                <div class="sc-subtext">Match #<?= (int)$p['id_match'] ?></div>
                            </td>
                            <td>
                                <div><?= formatDateFr($p['date_match']) ?></div>
                                <div class="sc-subtext"><?= formatTimeHm($p['heure_debut']) ?> - <?= formatTimeHm($p['heure_fin']) ?></div>
                            </td>
                            <td>
                                <div><?= e($p['nom_stadium']) ?></div>
                                <div class="sc-subtext"><?= e($p['adresse_stadium']) ?></div>
                            </td>
                            <td><?= e(niveauLabel((string)$p['niveau'], $config)) ?></td>
                            <td><?= formatDateTimeFr($p['date_inscription']) ?></td>
                            <td>
                                <span class="badge <?= statutParticipationBadgeClass((string)$p['statut']) ?>">
                                    <?= e(statutParticipationLabel((string)$p['statut'], $config)) ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php endif; ?>
