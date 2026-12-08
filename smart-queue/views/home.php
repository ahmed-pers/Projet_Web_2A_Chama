<?php /** Page d'accueil du front office. */ ?>
<section class="hero">
    <div class="hero-copy">
        <span class="eyebrow"><?= e(t('home.eyebrow')) ?></span>
        <h1><?= e(t('home.title1')) ?><br><span><?= e(t('home.title2')) ?></span></h1>
        <p class="hero-sub">
            <?= e(t('home.sub')) ?>
        </p>

        <div class="hero-actions">
            <a class="btn btn-primary btn-lg" href="<?= BASE_URL ?>/index.php?url=queue/take">
                <?= e(t('home.take')) ?>
            </a>
            <a class="btn btn-ghost btn-lg" href="<?= BASE_URL ?>/index.php?url=queue/status">
                <?= e(t('home.track')) ?>
            </a>
        </div>

        <p class="hero-note"><?= e(t('home.note')) ?></p>
    </div>

    <aside class="live-panel">
        <div class="live-head">
            <span class="live-dot"></span>
            <?= e(t('home.live')) ?>
            <span class="live-date"><?= date('d/m/Y') ?></span>
        </div>

        <?php if (empty($services)): ?>
            <p class="live-empty"><?= e(t('home.noServices')) ?></p>
        <?php else: ?>
            <ul class="live-list">
                <?php foreach ($services as $service): ?>
                    <li>
                        <div>
                            <p class="live-name"><?= e($service['name']) ?></p>
                            <p class="live-meta">
                                <?= (int) $service['waiting_count'] ?> <?= e(t('label.waiting')) ?>
                                · ≈ <?= (int) $service['estimate'] ?> <?= e(t('home.min')) ?>
                            </p>
                        </div>
                        <div class="live-side">
                            <?php if (!empty($service['current'])): ?>
                                <span class="live-code"><?= e($service['current']['code']) ?></span>
                            <?php else: ?>
                                <span class="live-code is-empty">—</span>
                            <?php endif; ?>
                            <span><?= e(t('home.called')) ?></span>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <p class="live-foot"><?= e(t('home.lastCalled')) ?></p>
    </aside>
</section>

<section class="block">
    <div class="block-head">
        <h2><?= e(t('home.choose')) ?></h2>
        <p><?= e(t('home.chooseSub')) ?></p>
    </div>

    <?php if (empty($services)): ?>
        <div class="empty">
            <p><?= e(t('home.noServices')) ?></p>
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
                            <span><?= e(t('label.waiting')) ?></span>
                        </div>
                        <div>
                            <strong>≈ <?= (int) $service['estimate'] ?> <?= e(t('home.min')) ?></strong>
                            <span><?= e(t('home.wait')) ?></span>
                        </div>
                    </div>

                    <a class="btn btn-outline btn-sm"
                       href="<?= BASE_URL ?>/index.php?url=queue/take&service_id=<?= (int) $service['id'] ?>">
                        <?= e(t('home.take')) ?>
                    </a>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<section class="steps">
    <h2><?= e(t('home.how')) ?></h2>
    <div class="steps-grid">
        <div>
            <span class="step-num">1</span>
            <h3><?= e(t('home.step1t')) ?></h3>
            <p><?= e(t('home.step1p')) ?></p>
        </div>
        <div>
            <span class="step-num">2</span>
            <h3><?= e(t('home.step2t')) ?></h3>
            <p><?= e(t('home.step2p')) ?></p>
        </div>
        <div>
            <span class="step-num">3</span>
            <h3><?= e(t('home.step3t')) ?></h3>
            <p><?= e(t('home.step3p')) ?></p>
        </div>
    </div>
</section>
