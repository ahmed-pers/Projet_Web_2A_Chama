<?php /** Profil et historique des tickets du client. */ ?>
<section class="page-narrow">
    <div class="page-head">
        <span class="eyebrow"><?= e(t('auth.client')) ?></span>
        <h1><?= e(t('profile.title')) ?></h1>
        <p><?= e(t('profile.greeting', ['name' => $user['name']])) ?></p>
    </div>

    <div class="profile-card">
        <div>
            <span><?= e(t('label.email')) ?></span>
            <strong><?= e($user['email']) ?></strong>
        </div>
        <div>
            <span><?= e(t('label.phoneShort')) ?></span>
            <strong><?= e($user['phone'] ?: t('profile.phoneEmpty')) ?></strong>
        </div>
        <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/index.php?url=user/logout"><?= e(t('nav.logout')) ?></a>
    </div>

    <div class="block-head" style="margin-top: 30px;">
        <h2><?= e(t('profile.history')) ?></h2>
        <a class="btn btn-primary btn-sm" href="<?= BASE_URL ?>/index.php?url=queue/take"><?= e(t('profile.newTicket')) ?></a>
    </div>

    <?php if (empty($tickets)): ?>
        <div class="empty">
            <p><?= e(t('profile.empty')) ?></p>
            <a class="btn btn-primary" href="<?= BASE_URL ?>/index.php?url=queue/take"><?= e(t('profile.take')) ?></a>
        </div>
    <?php else: ?>
        <div class="ticket-list">
            <?php foreach ($tickets as $ticket): ?>
                <article class="ticket-item">
                    <div>
                        <span class="ticket-code-small"><?= e($ticket['code']) ?></span>
                        <p class="meta"><?= e($ticket['service_name']) ?> · <?= date('d/m/Y H:i', strtotime($ticket['created_at'])) ?></p>
                    </div>
                    <div class="right">
                        <span class="badge badge-<?= e($ticket['status']) ?>"><?= e(status_label($ticket['status'])) ?></span>
                        <a class="btn btn-outline btn-sm"
                           href="<?= BASE_URL ?>/index.php?url=queue/status&code=<?= urlencode($ticket['code']) ?>">
                            <?= e(t('profile.track')) ?>
                        </a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
