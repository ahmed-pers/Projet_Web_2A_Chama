<?php /** Connexion au back office. */ ?>
<section class="auth">
    <div class="auth-card">
        <span class="eyebrow"><?= e(t('adminnav.caption')) ?></span>
        <h1><?= e(t('auth.login')) ?></h1>
        <p class="muted small"><?= e(t('adminlogin.sub')) ?></p>

        <?php if ($error !== ''): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" action="<?= BASE_URL ?>/index.php?url=admin/login/auth" class="form" data-validate novalidate>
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
                       data-rule="required">
                <small class="field-error" data-error-for="password"></small>
            </div>

            <button type="submit" class="btn btn-primary btn-block"><?= e(t('auth.submit')) ?></button>
        </form>

        <div class="auth-hint">
            <p><?= e(t('auth.haveNo')) ?> <a href="<?= BASE_URL ?>/index.php?url=user/register"><?= e(t('auth.registerLink')) ?></a>.</p>
        </div>
    </div>
</section>
