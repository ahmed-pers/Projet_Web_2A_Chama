<?php /** Connexion d'un client. */ ?>
<section class="auth">
    <div class="auth-card">
        <span class="eyebrow"><?= e(t('auth.client')) ?></span>
        <h1><?= e(t('auth.login')) ?></h1>
        <p class="muted small"><?= e(t('auth.loginSub')) ?></p>

        <?php if ($error !== ''): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" action="<?= BASE_URL ?>/index.php?url=user/auth" class="form" data-validate novalidate>
            <div class="field">
                <label for="email"><?= e(t('label.email')) ?></label>
                <input type="email"
                       id="email"
                       name="email"
                       value="<?= e($email) ?>"
                       placeholder="vous@exemple.com"
                       data-rule="required|email|max:150">
                <small class="field-error" data-error-for="email"></small>
            </div>

            <div class="field">
                <label for="password"><?= e(t('label.password')) ?></label>
                <input type="password"
                       id="password"
                       name="password"
                       placeholder="<?= e(t('auth.passwordYour')) ?>"
                       data-rule="required|min:6|max:100">
                <small class="field-error" data-error-for="password"></small>
            </div>

            <button type="submit" class="btn btn-primary btn-block"><?= e(t('auth.submit')) ?></button>
        </form>

        <div class="auth-switch">
            <?= e(t('auth.noAccount')) ?> <a href="<?= BASE_URL ?>/index.php?url=user/register"><?= e(t('auth.signup')) ?></a>
        </div>

        <div class="auth-hint">
            <p><a href="<?= BASE_URL ?>/index.php?url=admin/login"><?= e(t('auth.adminLink')) ?></a></p>
        </div>
    </div>
</section>
