<?php /** Formulaire de prise de ticket. */ ?>
<section class="page-narrow">
    <a class="back-link" href="<?= BASE_URL ?>/index.php">← Retour à l'accueil</a>

    <div class="page-head">
        <span class="eyebrow">Nouveau ticket</span>
        <h1>Prendre un ticket</h1>
        <p>Choisissez un service et laissez-nous vos coordonnées.</p>
    </div>

    <?php if (!empty($errors['global'])): ?>
        <div class="alert alert-error"><?= e($errors['global']) ?></div>
    <?php endif; ?>

    <?php if ($linkedUser): ?>
        <div class="alert alert-info">
            Vos informations sont préremplies. Ce ticket sera ajouté à votre espace « Mes tickets ».
        </div>
    <?php else: ?>
        <p class="form-hint" style="margin-bottom: 16px;">
            <a href="<?= BASE_URL ?>/index.php?url=user/login">Connectez-vous</a> ou
            <a href="<?= BASE_URL ?>/index.php?url=user/register">créez un compte</a> pour garder vos tickets.
        </p>
    <?php endif; ?>

    <?php if (empty($services)): ?>
        <div class="empty">
            <p>Aucun service n'est ouvert pour le moment. Revenez plus tard.</p>
        </div>
    <?php else: ?>
        <form method="post"
              action="<?= BASE_URL ?>/index.php?url=queue/store"
              class="card form"
              data-validate
              novalidate>

            <div class="field">
                <label for="service_id">Service</label>
                <select id="service_id" name="service_id" data-rule="required">
                    <option value="">-- Choisir un service --</option>
                    <?php foreach ($services as $service): ?>
                        <option value="<?= (int) $service['id'] ?>"
                            <?= (string) ($old['service_id'] ?? '') === (string) $service['id'] ? 'selected' : '' ?>>
                            <?= e($service['name']) ?> (≈ <?= (int) $service['avg_minutes'] ?> min / personne)
                        </option>
                    <?php endforeach; ?>
                </select>
                <small class="field-error" data-error-for="service_id"><?= e($errors['service_id'] ?? '') ?></small>
            </div>

            <div class="field">
                <label for="client_name">Nom complet</label>
                <input type="text"
                       id="client_name"
                       name="client_name"
                       value="<?= e($old['client_name'] ?? '') ?>"
                       placeholder="Ex : Ahmed Ben Ali"
                       data-rule="required|min:3|max:100">
                <small class="field-error" data-error-for="client_name"><?= e($errors['client_name'] ?? '') ?></small>
            </div>

            <div class="field">
                <label for="phone">Numéro de téléphone</label>
                <input type="text"
                       id="phone"
                       name="phone"
                       value="<?= e($old['phone'] ?? '') ?>"
                       placeholder="8 chiffres, ex : 25123456"
                       data-rule="required|phone">
                <small class="field-error" data-error-for="phone"><?= e($errors['phone'] ?? '') ?></small>
            </div>

            <button type="submit" class="btn btn-primary btn-block btn-lg">Obtenir mon ticket</button>

            <p class="form-note">Un seul ticket actif par numéro de téléphone et par jour.</p>
        </form>
    <?php endif; ?>
</section>
