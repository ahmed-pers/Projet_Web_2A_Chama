<?php /** Inscription d'un client. */ ?>
<section class="auth">
    <div class="auth-card">
        <span class="eyebrow">Espace client</span>
        <h1>Créer un compte</h1>
        <p class="muted small">Retrouvez tous vos tickets et gagnez du temps lors de votre prochaine visite.</p>

        <?php if (!empty($errors['global'])): ?>
            <div class="alert alert-error"><?= e($errors['global']) ?></div>
        <?php endif; ?>

        <form method="post" action="<?= BASE_URL ?>/index.php?url=user/store" class="form" data-validate novalidate>
            <div class="field">
                <label for="name">Nom complet</label>
                <input type="text"
                       id="name"
                       name="name"
                       value="<?= e($old['name'] ?? '') ?>"
                       placeholder="Ex : Ahmed Ben Ali"
                       data-rule="required|min:3|max:100">
                <small class="field-error" data-error-for="name"><?= e($errors['name'] ?? '') ?></small>
            </div>

            <div class="field">
                <label for="email">Email</label>
                <input type="email"
                       id="email"
                       name="email"
                       value="<?= e($old['email'] ?? '') ?>"
                       placeholder="vous@exemple.com"
                       data-rule="required|email|max:150">
                <small class="field-error" data-error-for="email"><?= e($errors['email'] ?? '') ?></small>
            </div>

            <div class="field">
                <label for="phone">Téléphone</label>
                <input type="text"
                       id="phone"
                       name="phone"
                       value="<?= e($old['phone'] ?? '') ?>"
                       placeholder="8 chiffres, ex : 25123456"
                       data-rule="phone">
                <small class="field-error" data-error-for="phone"><?= e($errors['phone'] ?? '') ?></small>
            </div>

            <div class="field-row">
                <div class="field">
                    <label for="password">Mot de passe</label>
                    <input type="password"
                           id="password"
                           name="password"
                           placeholder="6 caractères minimum"
                           data-rule="required|min:6|max:100">
                    <small class="field-error" data-error-for="password"><?= e($errors['password'] ?? '') ?></small>
                </div>

                <div class="field">
                    <label for="password_confirm">Confirmer</label>
                    <input type="password"
                           id="password_confirm"
                           name="password_confirm"
                           placeholder="Répétez le mot de passe"
                           data-rule="required|match:password">
                    <small class="field-error" data-error-for="password_confirm"><?= e($errors['password_confirm'] ?? '') ?></small>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-block">Créer mon compte</button>
        </form>

        <div class="auth-switch">
            Déjà inscrit ? <a href="<?= BASE_URL ?>/index.php?url=user/login">Se connecter</a>
        </div>
    </div>
</section>
