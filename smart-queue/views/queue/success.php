<?php
/** Confirmation du ticket créé. */
$peopleAhead = max(0, (int) $position - 1);
$wait = $peopleAhead * (int) $ticket['avg_minutes'];
?>
<section class="page-narrow">
    <div class="ticket">
        <div class="ticket-top">
            <span class="eyebrow">Ticket confirmé</span>
            <p class="ticket-code"><?= e($ticket['code']) ?></p>
            <p class="ticket-service"><?= e($ticket['service_name']) ?></p>
        </div>

        <div class="ticket-body">
            <div class="ticket-grid">
                <div>
                    <span>Nom</span>
                    <strong><?= e($ticket['client_name']) ?></strong>
                </div>
                <div>
                    <span>Téléphone</span>
                    <strong><?= e($ticket['phone']) ?></strong>
                </div>
                <div>
                    <span>Heure</span>
                    <strong><?= short_time($ticket['created_at']) ?></strong>
                </div>
                <div>
                    <span>Position</span>
                    <strong>
                        <?= (int) $position === 1 ? 'Vous êtes le prochain' : (int) $position . 'e dans la file' ?>
                    </strong>
                </div>
                <div>
                    <span>Attente estimée</span>
                    <strong><?= $wait === 0 ? "Moins d'une minute" : '≈ ' . $wait . ' min' ?></strong>
                </div>
                <div>
                    <span>Statut</span>
                    <strong>
                        <span class="badge badge-<?= e($ticket['status']) ?>">
                            <?= status_label($ticket['status']) ?>
                        </span>
                    </strong>
                </div>
            </div>
        </div>

        <div class="ticket-actions">
            <a class="btn btn-primary" href="<?= BASE_URL ?>/index.php?url=queue/status&code=<?= urlencode($ticket['code']) ?>">
                Suivre mon ticket
            </a>
            <?php if ($linkedUser): ?>
                <a class="btn btn-outline" href="<?= BASE_URL ?>/index.php?url=user/profile">Voir mes tickets</a>
            <?php endif; ?>
            <a class="btn btn-outline" href="<?= BASE_URL ?>/index.php">Retour à l'accueil</a>
        </div>
    </div>

    <p class="form-note" style="margin-top: 16px;">
        Conservez ce code : il vous permet de suivre votre position à tout moment.
    </p>
</section>
