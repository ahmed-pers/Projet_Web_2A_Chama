<?php /** Page d'accueil du front office. */ ?>
<section class="hero">
    <div class="hero-copy">
        <span class="eyebrow">File d'attente en ligne</span>
        <h1>Votre tour arrive.<br><span>Sans faire la queue.</span></h1>
        <p class="hero-sub">
            Prenez un ticket en quelques secondes, puis suivez votre position
            depuis votre téléphone. Créez un compte pour retrouver tous vos tickets.
        </p>

        <div class="hero-actions">
            <a class="btn btn-primary btn-lg" href="<?= BASE_URL ?>/index.php?url=queue/take">
                Prendre un ticket
            </a>
            <a class="btn btn-ghost btn-lg" href="<?= BASE_URL ?>/index.php?url=queue/status">
                Suivre mon ticket
            </a>
        </div>

        <p class="hero-note">Gratuit · Historique avec un compte · Remise à zéro chaque jour</p>
    </div>

    <aside class="live-panel">
        <div class="live-head">
            <span class="live-dot"></span>
            En direct
            <span class="live-date"><?= date('d/m/Y') ?></span>
        </div>

        <?php if (empty($services)): ?>
            <p class="live-empty">Aucun service n'est ouvert pour le moment.</p>
        <?php else: ?>
            <ul class="live-list">
                <?php foreach ($services as $service): ?>
                    <li>
                        <div>
                            <p class="live-name"><?= e($service['name']) ?></p>
                            <p class="live-meta">
                                <?= (int) $service['waiting_count'] ?> en attente
                                · ≈ <?= (int) $service['estimate'] ?> min
                            </p>
                        </div>
                        <div class="live-side">
                            <?php if (!empty($service['current'])): ?>
                                <span class="live-code"><?= e($service['current']['code']) ?></span>
                            <?php else: ?>
                                <span class="live-code is-empty">—</span>
                            <?php endif; ?>
                            <span>Appelé</span>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <p class="live-foot">Dernier numéro appelé par service.</p>
    </aside>
</section>

<section class="block">
    <div class="block-head">
        <h2>Choisissez votre service</h2>
        <p>Le temps d'attente est estimé à partir de la file actuelle.</p>
    </div>

    <?php if (empty($services)): ?>
        <div class="empty">
            <p>Aucun service n'est ouvert pour le moment. Revenez un peu plus tard.</p>
        </div>
    <?php else: ?>
        <div class="service-list">
            <?php foreach ($services as $service): ?>
                <article class="service-row">
                    <span class="service-prefix"><?= e($service['prefix']) ?></span>

                    <div class="service-main">
                        <h3><?= e($service['name']) ?></h3>
                        <p><?= e($service['description']) ?></p>
                    </div>

                    <div class="service-metrics">
                        <div>
                            <strong><?= (int) $service['waiting_count'] ?></strong>
                            <span>En attente</span>
                        </div>
                        <div>
                            <strong>≈ <?= (int) $service['estimate'] ?> min</strong>
                            <span>Attente</span>
                        </div>
                    </div>

                    <a class="btn btn-outline btn-sm"
                       href="<?= BASE_URL ?>/index.php?url=queue/take&service_id=<?= (int) $service['id'] ?>">
                        Prendre un ticket
                    </a>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<section class="steps">
    <h2>Comment ça marche ?</h2>
    <div class="steps-grid">
        <div>
            <span class="step-num">1</span>
            <h3>Choisissez un service</h3>
            <p>Consultez les services ouverts et leur temps d'attente estimé.</p>
        </div>
        <div>
            <span class="step-num">2</span>
            <h3>Recevez votre ticket</h3>
            <p>Indiquez votre nom et votre téléphone, votre numéro s'affiche aussitôt.</p>
        </div>
        <div>
            <span class="step-num">3</span>
            <h3>Suivez votre tour</h3>
            <p>Gardez votre code et vérifiez votre position à tout moment.</p>
        </div>
    </div>
</section>
