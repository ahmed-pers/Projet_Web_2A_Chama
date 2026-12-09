<?php
/** Suivi d'un ticket avec son code. */
$wait = 0;
if ($ticket) {
    $peopleAhead = max(0, (int) $position - 1);
    $wait = $peopleAhead * (int) $ticket['avg_minutes'];
}
?>
<section class="page-narrow">
    <a class="back-link" href="<?= BASE_URL ?>/index.php"><?= e(t('track.back')) ?></a>

    <div class="page-head">
        <span class="eyebrow"><?= e(t('track.eyebrow')) ?></span>
        <h1><?= e(t('track.title')) ?></h1>
        <p><?= e(t('track.sub')) ?></p>
    </div>

    <form method="post" action="<?= BASE_URL ?>/index.php?url=queue/status" class="card form" data-validate novalidate>
        <div class="field">
            <label for="code"><?= e(t('track.code')) ?></label>
            <input type="text"
                   id="code"
                   name="code"
                   value="<?= e($code) ?>"
                   placeholder="<?= e(t('track.codePlaceholder')) ?>"
                   data-rule="required">
            <small class="field-error" data-error-for="code"></small>
        </div>
        <button type="submit" class="btn btn-primary btn-block"><?= e(t('track.submit')) ?></button>
    </form>

    <?php if ($error !== ''): ?>
        <div class="alert alert-error" style="margin-top: 20px;"><?= e($error) ?></div>
    <?php endif; ?>

    <?php if ($ticket): ?>
        <div class="result">
            <div class="result-head">
                <div>
                    <span class="eyebrow"><?= e(t('track.ticket')) ?></span>
                    <h2><?= e($ticket['code']) ?></h2>
                    <p class="muted"><?= e($ticket['service_name']) ?></p>
                </div>
                <span class="badge badge-<?= e($ticket['status']) ?>"><?= e(status_label($ticket['status'])) ?></span>
            </div>

            <?php if ($ticket['status'] === 'waiting'): ?>
                <div class="result-grid">
                    <div>
                        <span><?= e(t('track.position')) ?></span>
                        <strong><?= (int) $position ?></strong>
                    </div>
                    <div>
                        <span><?= e(t('label.waitEstimate')) ?></span>
                        <strong><?= $wait === 0
                            ? e(t('track.next'))
                            : '≈ ' . $wait . ' ' . e(t('home.min')) ?></strong>
                    </div>
                </div>
                <p class="muted small"><?= e(t('track.nearby')) ?></p>
            <?php elseif ($ticket['status'] === 'called'): ?>
                <div class="alert alert-info">
                    <strong><?= e(t('track.turn')) ?></strong> <?= e(t('track.desk')) ?>
                </div>
                <p class="muted small"><?= e(t('track.calledAt', ['time' => short_time($ticket['called_at'])])) ?></p>
            <?php elseif ($ticket['status'] === 'served'): ?>
                <div class="alert alert-success"><?= e(t('track.served')) ?></div>
            <?php else: ?>
                <div class="alert alert-error">
                    <?= e(t('track.absent')) ?>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</section>
