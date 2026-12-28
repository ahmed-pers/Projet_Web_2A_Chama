<section class="fo-hero">
    <div class="fo-hero-pattern" aria-hidden="true"></div>
    <div class="fo-hero-grid">
        <div class="fo-hero-content">
            <span class="fo-badge-pill">
                <span class="fo-badge-dot"></span>
                Smart Sport &bull; Sport Random Players
            </span>
            <h1>Jouez sans attendre. <span>Équipes équilibrées</span> &amp; terrains vérifiés.</h1>
            <p>Découvrez les prochains matchs ouverts, localisez les stades à travers la Tunisie, inscrivez-vous selon votre niveau et suivez votre participation en direct.</p>
            <div class="fo-hero-actions">
                <a href="index.php?r=front/participations/create" class="btn btn-secondary">Rejoindre un match</a>
                <a href="index.php?r=front/stades" class="btn btn-hero-light">Smart Stadium Locator</a>
            </div>
            <div class="fo-hero-highlights">
                <div class="fo-highlight-item">
                    <strong>Équipes équilibrées</strong>
                    <span>Répartition automatique par niveau</span>
                </div>
                <div class="fo-highlight-item">
                    <strong>Stades géolocalisés</strong>
                    <span>Carte interactive en Tunisie</span>
                </div>
                <div class="fo-highlight-item">
                    <strong>Suivi en temps réel</strong>
                    <span>Statut de validation instantané</span>
                </div>
            </div>
        </div>

        <div class="fo-hero-showcase">
            <div class="fo-showcase-card">
                <div class="fo-showcase-top">
                    <span class="fo-showcase-tag">Aperçu des rencontres</span>
                    <span class="fo-showcase-accent"><?= (int)($matchStats['a_venir'] ?? 0) ?> ouverts</span>
                </div>
                <div class="fo-showcase-number"><?= (int)($matchStats['total'] ?? 0) ?></div>
                <div class="fo-showcase-label">Matchs enregistrés au total</div>
                <div class="fo-showcase-divider"></div>
                <div class="fo-showcase-metrics">
                    <div>
                        <strong><?= (int)($participationStats['acceptees'] ?? 0) ?></strong>
                        <span>Joueurs validés</span>
                    </div>
                    <div>
                        <strong><?= (int)($stadiumCount ?? 0) ?></strong>
                        <span>Stades actifs</span>
                    </div>
                    <div>
                        <strong><?= (int)($matchStats['complets'] ?? 0) ?></strong>
                        <span>Complets</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="fo-stats-strip">
    <article class="fo-stat-box">
        <span class="fo-stat-kicker">Matchs ouverts</span>
        <strong class="fo-stat-num"><?= (int)($matchStats['a_venir'] ?? 0) ?></strong>
        <span class="fo-stat-note">Sur <?= (int)($matchStats['total'] ?? 0) ?> matchs enregistrés</span>
    </article>
    <article class="fo-stat-box fo-stat-box-accent">
        <span class="fo-stat-kicker">Joueurs inscrits</span>
        <strong class="fo-stat-num"><?= (int)($participationStats['acceptees'] ?? 0) ?></strong>
        <span class="fo-stat-note"><?= (int)($participationStats['en_attente'] ?? 0) ?> demande(s) en attente</span>
    </article>
    <article class="fo-stat-box">
        <span class="fo-stat-kicker">Stades partenaires</span>
        <strong class="fo-stat-num"><?= (int)($stadiumCount ?? 0) ?></strong>
        <span class="fo-stat-note">Infrastructures Smart City</span>
    </article>
    <article class="fo-stat-box">
        <span class="fo-stat-kicker">Matchs complets</span>
        <strong class="fo-stat-num"><?= (int)($matchStats['complets'] ?? 0) ?></strong>
        <span class="fo-stat-note">Effectif au complet</span>
    </article>
</section>

<section class="fo-steps-banner">
    <div class="fo-step-item">
        <span class="fo-step-num">01</span>
        <div>
            <strong>Choisissez un match ou un stade</strong>
            <p>Filtrez par discipline, date ou gouvernorat selon vos disponibilités.</p>
        </div>
    </div>
    <div class="fo-step-item">
        <span class="fo-step-num">02</span>
        <div>
            <strong>Indiquez votre niveau</strong>
            <p>Inscription rapide avec votre niveau pour composer des équipes équilibrées.</p>
        </div>
    </div>
    <div class="fo-step-item">
        <span class="fo-step-num">03</span>
        <div>
            <strong>Suivez votre validation</strong>
            <p>Vérifiez à tout moment l'état de votre participation en un clic.</p>
        </div>
    </div>
</section>

<section class="sc-card fo-section-card">
    <div class="sc-card-header">
        <div>
            <span class="fo-section-eyebrow">À l'affiche</span>
            <h2>Prochains matchs disponibles</h2>
            <p class="sc-muted">Sélectionnez une rencontre pour consulter le stade, les horaires et les places restantes.</p>
        </div>
        <a href="index.php?r=front/matchs" class="btn btn-outline btn-sm">Tous les matchs &rarr;</a>
    </div>

    <?php if (empty($upcomingMatchs)): ?>
        <div class="sc-empty">
            <p>Aucun match à venir pour le moment.</p>
        </div>
    <?php else: ?>
        <div class="sc-match-grid">
            <?php foreach ($upcomingMatchs as $m): ?>
                <?php
                    $accepted = (int)$m['inscrits_acceptes'];
                    $total = max(1, (int)$m['nombre_joueurs']);
                    $pct = min(100, (int)round(($accepted / $total) * 100));
                    $places = (int)$m['places_restantes'];
                ?>
                <article class="sc-match-card fo-match-card">
                    <div class="sc-match-card-top">
                        <span class="sc-sport-tag"><?= e($m['sport']) ?></span>
                        <span class="badge <?= statutMatchBadgeClass((string)$m['statut']) ?>">
                            <?= e(statutMatchLabel((string)$m['statut'], $config)) ?>
                        </span>
                    </div>
                    <h3>Match #<?= (int)$m['id_match'] ?> &mdash; <?= e($m['sport']) ?></h3>
                    <ul class="sc-match-meta">
                        <li><strong>Date :</strong> <?= formatDateFr($m['date_match']) ?></li>
                        <li><strong>Horaire :</strong> <?= formatTimeHm($m['heure_debut']) ?> - <?= formatTimeHm($m['heure_fin']) ?></li>
                        <li><strong>Stade :</strong> <?= e($m['nom_stadium'] ?? 'Stade à définir') ?></li>
                    </ul>
                    <div class="sc-progress-wrap">
                        <div class="sc-progress-head">
                            <span>Joueurs : <?= $accepted ?> / <?= $total ?></span>
                            <span><?= $places ?> place(s) libre(s)</span>
                        </div>
                        <div class="sc-progress-bar">
                            <div class="sc-progress-fill" style="width: <?= $pct ?>%"></div>
                        </div>
                    </div>
                    <div class="sc-match-card-actions">
                        <a href="index.php?r=front/matchs/show&id=<?= (int)$m['id_match'] ?>" class="btn btn-outline btn-sm">Détails</a>
                        <?php if ($places > 0 && $m['statut'] !== 'complet'): ?>
                            <a href="index.php?r=front/participations/create&id_match=<?= (int)$m['id_match'] ?>" class="btn btn-primary btn-sm">Participer</a>
                        <?php else: ?>
                            <span class="btn btn-disabled btn-sm">Complet</span>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
