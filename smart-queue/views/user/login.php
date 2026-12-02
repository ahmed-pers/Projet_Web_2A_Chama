<?php /** Connexion d'un client. */ ?>
<section class="auth">
    <div class="auth-card">
        <span class="eyebrow">Espace client</span>
        <h1>Connexion</h1>
        <p class="muted small">Connectez-vous pour suivre vos tickets et prendre un nouveau ticket plus vite.</p>

        <?php if ($error !== ''): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" action="<?= BASE_URL ?>/index.php?url=user/auth" class="form" data-validate novalidate>
            <div class="field">
                <label for="email">Email</label>
                <input type="email"
                       id="email"
                       name="email"
                       value="<?= e($email) ?>"
                       placeholder="vous@exemple.com"
                       data-rule="required|email|max:150">
                <small class="field-error" data-error-for="email"></small>
            </div>

            <div class="field">
                <label for="password">Mot de passe</label>
                <input type="password"
                       id="password"
                       name="password"
                       placeholder="Votre mot de passe"
                       data-rule="required|min:6|max:100">
                <small class="field-error" data-error-for="password"></small>
            </div>

            <button type="submit" class="btn btn-primary btn-block">Se connecter</button>
        </form>

        <div class="auth-switch">
            Pas encore de compte ? <a href="<?= BASE_URL ?>/index.php?url=user/register">S'inscrire</a>
        </div>

        <div class="auth-hint">
            <p>Compte de démonstration : <code>demo@smartqueue.local</code> / <code>demo1234</code></p>
            <p><a href="<?= BASE_URL ?>/index.php?url=admin/login">Espace administrateur →</a></p>
        </div>
    </div>
</section>
