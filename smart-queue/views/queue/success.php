<?php
/** Confirmation du ticket créé. */
$peopleAhead = max(0, (int) $position - 1);
$wait = $peopleAhead * (int) $ticket['avg_minutes'];
?>
<section class="page-narrow">
    <div class="ticket">
        <div class="ticket-top">
            <span class="eyebrow"><?= e(t('success.eyebrow')) ?></span>
            <p class="ticket-code"><?= e($ticket['code']) ?></p>
            <p class="ticket-service"><?= e($ticket['service_name']) ?></p>
        </div>

        <div class="ticket-body">
            <div class="ticket-grid">
                <div>
                    <span><?= e(t('label.nameShort')) ?></span>
                    <strong><?= e($ticket['client_name']) ?></strong>
                </div>
                <div>
                    <span><?= e(t('label.phoneShort')) ?></span>
                    <strong><?= e($ticket['phone']) ?></strong>
                </div>
                <div>
                    <span><?= e(t('label.time')) ?></span>
                    <strong><?= short_time($ticket['created_at']) ?></strong>
                </div>
                <div>
                    <span><?= e(t('label.position')) ?></span>
                    <strong>
                        <?= (int) $position === 1
                            ? e(t('success.next'))
                            : e(t('success.positionN', ['n' => (int) $position])) ?>
                    </strong>
                </div>
                <div>
                    <span><?= e(t('label.waitEstimate')) ?></span>
                    <strong><?= $wait === 0
                        ? e(t('success.lessMinute'))
                        : '≈ ' . $wait . ' ' . e(t('home.min')) ?></strong>
                </div>
                <div>
                    <span><?= e(t('label.status')) ?></span>
                    <strong>
                        <span class="badge badge-<?= e($ticket['status']) ?>">
                            <?= e(status_label($ticket['status'])) ?>
                        </span>
                    </strong>
                </div>
            </div>
        </div>

        <div class="ticket-actions">
            <a class="btn btn-primary" href="<?= BASE_URL ?>/index.php?url=queue/status&code=<?= urlencode($ticket['code']) ?>">
                <?= e(t('success.track')) ?>
            </a>
            <?php if ($linkedUser): ?>
                <a class="btn btn-outline" href="<?= BASE_URL ?>/index.php?url=user/profile"><?= e(t('success.myTickets')) ?></a>
            <?php endif; ?>
            <a class="btn btn-outline" href="<?= BASE_URL ?>/index.php"><?= e(t('success.home')) ?></a>
        </div>
    </div>

    <p class="form-note" style="margin-top: 16px;">
        <?= e(t('success.note')) ?>
    </p>
</section>
