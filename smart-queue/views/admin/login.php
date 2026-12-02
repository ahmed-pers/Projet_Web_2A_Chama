<?php /** Connexion au back office. */ ?>
<section class="auth">
    <div class="auth-card">
        <span class="eyebrow">Back office</span>
        <h1>Connexion</h1>
        <p class="muted small">Accédez à la gestion des services et de la file d'attente.</p>

        <?php if ($error !== ''): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" action="<?= BASE_URL ?>/index.php?url=admin/login/auth" class="form" data-validate novalidate>
            <div class="field">
                <label for="email">Email</label>
                <input type="email"
                       id="email"
                       name="email"
                       value="<?= e($email) ?>"
                       placeholder="admin@smartqueue.local"
                       data-rule="required|email|max:150">
                <small class="field-error" data-error-for="email"></small>
            </div>

            <div class="field">
                <label for="password">Mot de passe</label>
                <input type="password"
                       id="password"
                       name="password"
                       placeholder="Votre mot de passe"
                       data-rule="required">
                <small class="field-error" data-error-for="password"></small>
            </div>

            <button type="submit" class="btn btn-primary btn-block">Se connecter</button>
        </form>

        <div class="auth-hint">
            <p>Compte de démonstration</p>
            <p>Email : <code>admin@smartqueue.local</code></p>
            <p>Mot de passe : <code>admin123</code></p>
            <p style="margin-top: 8px;">Vous n'avez pas de compte ? <a href="<?= BASE_URL ?>/index.php?url=user/register">Inscrivez-vous</a>.</p>
        </div>
    </div>
</section>
