<?php
/** Suivi d'un ticket avec son code. */
$wait = 0;
if ($ticket) {
    $peopleAhead = max(0, (int) $position - 1);
    $wait = $peopleAhead * (int) $ticket['avg_minutes'];
}
?>
<section class="page-narrow">
    <a class="back-link" href="<?= BASE_URL ?>/index.php">← Retour à l'accueil</a>

    <div class="page-head">
        <span class="eyebrow">Suivi en ligne</span>
        <h1>Suivre mon ticket</h1>
        <p>Entrez le code reçu lors de la prise de ticket (ex : CL-001).</p>
    </div>

    <form method="post" action="<?= BASE_URL ?>/index.php?url=queue/status" class="card form" data-validate novalidate>
        <div class="field">
            <label for="code">Code du ticket</label>
            <input type="text"
                   id="code"
                   name="code"
                   value="<?= e($code) ?>"
                   placeholder="Ex : CL-001"
                   data-rule="required">
            <small class="field-error" data-error-for="code"></small>
        </div>
        <button type="submit" class="btn btn-primary btn-block">Vérifier ma position</button>
    </form>

    <?php if ($error !== ''): ?>
        <div class="alert alert-error" style="margin-top: 20px;"><?= e($error) ?></div>
    <?php endif; ?>

    <?php if ($ticket): ?>
        <div class="result">
            <div class="result-head">
                <div>
                    <span class="eyebrow">Ticket</span>
                    <h2><?= e($ticket['code']) ?></h2>
                    <p class="muted"><?= e($ticket['service_name']) ?></p>
                </div>
                <span class="badge badge-<?= e($ticket['status']) ?>"><?= status_label($ticket['status']) ?></span>
            </div>

            <?php if ($ticket['status'] === 'waiting'): ?>
                <div class="result-grid">
                    <div>
                        <span>Position</span>
                        <strong><?= (int) $position ?></strong>
                    </div>
                    <div>
                        <span>Attente estimée</span>
                        <strong><?= $wait === 0 ? 'Vous êtes le prochain' : '≈ ' . $wait . ' min' ?></strong>
                    </div>
                </div>
                <p class="muted small">Restez à proximité : votre numéro sera bientôt appelé.</p>
            <?php elseif ($ticket['status'] === 'called'): ?>
                <div class="alert alert-info">
                    <strong>C'est votre tour !</strong> Présentez-vous au guichet maintenant.
                </div>
                <p class="muted small">Appelé à <?= short_time($ticket['called_at']) ?>.</p>
            <?php elseif ($ticket['status'] === 'served'): ?>
                <div class="alert alert-success">Votre ticket a été traité. Merci de votre visite.</div>
            <?php else: ?>
                <div class="alert alert-error">
                    Ce ticket est marqué comme absent. Merci de reprendre un ticket si besoin.
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</section>
