<?php /** Profil et historique des tickets du client. */ ?>
<section class="page-narrow">
    <div class="page-head">
        <span class="eyebrow">Espace client</span>
        <h1>Mes tickets</h1>
        <p>Bonjour <?= e($user['name']) ?> — retrouvez ici tous vos tickets.</p>
    </div>

    <div class="profile-card">
        <div>
            <span>Email</span>
            <strong><?= e($user['email']) ?></strong>
        </div>
        <div>
            <span>Téléphone</span>
            <strong><?= e($user['phone'] ?: 'Non renseigné') ?></strong>
        </div>
        <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/index.php?url=user/logout">Déconnexion</a>
    </div>

    <div class="block-head" style="margin-top: 30px;">
        <h2>Historique</h2>
        <a class="btn btn-primary btn-sm" href="<?= BASE_URL ?>/index.php?url=queue/take">+ Nouveau ticket</a>
    </div>

    <?php if (empty($tickets)): ?>
        <div class="empty">
            <p>Vous n'avez pas encore pris de ticket.</p>
            <a class="btn btn-primary" href="<?= BASE_URL ?>/index.php?url=queue/take">Prendre un ticket</a>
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
                        <span class="badge badge-<?= e($ticket['status']) ?>"><?= status_label($ticket['status']) ?></span>
                        <a class="btn btn-outline btn-sm"
                           href="<?= BASE_URL ?>/index.php?url=queue/status&code=<?= urlencode($ticket['code']) ?>">
                            Suivre
                        </a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
