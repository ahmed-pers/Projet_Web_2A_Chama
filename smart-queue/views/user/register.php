<?php /** Inscription d'un client. */ ?>
<section class="auth">
    <div class="auth-card">
        <span class="eyebrow"><?= e(t('auth.client')) ?></span>
        <h1><?= e(t('auth.registerTitle')) ?></h1>
        <p class="muted small"><?= e(t('auth.registerSub')) ?></p>

        <?php if (!empty($errors['global'])): ?>
            <div class="alert alert-error"><?= e($errors['global']) ?></div>
        <?php endif; ?>

        <form method="post" action="<?= BASE_URL ?>/index.php?url=user/store" class="form" data-validate novalidate>
            <div class="field">
                <label for="name"><?= e(t('label.name')) ?></label>
                <input type="text"
                       id="name"
                       name="name"
                       value="<?= e($old['name'] ?? '') ?>"
                       placeholder="<?= e(t('take.namePlaceholder')) ?>"
                       data-rule="required|min:3|max:100">
                <small class="field-error" data-error-for="name"><?= e($errors['name'] ?? '') ?></small>
            </div>

            <div class="field">
                <label for="email"><?= e(t('label.email')) ?></label>
                <input type="email"
                       id="email"
                       name="email"
                       value="<?= e($old['email'] ?? '') ?>"
                       placeholder="vous@exemple.com"
                       data-rule="required|email|max:150">
                <small class="field-error" data-error-for="email"><?= e($errors['email'] ?? '') ?></small>
            </div>

            <div class="field">
                <label for="phone"><?= e(t('label.phoneShort')) ?></label>
                <input type="text"
                       id="phone"
                       name="phone"
                       value="<?= e($old['phone'] ?? '') ?>"
                       placeholder="<?= e(t('take.phonePlaceholder')) ?>"
                       data-rule="phone">
                <small class="field-error" data-error-for="phone"><?= e($errors['phone'] ?? '') ?></small>
            </div>

            <div class="field-row">
                <div class="field">
                    <label for="password"><?= e(t('label.password')) ?></label>
                    <input type="password"
                           id="password"
                           name="password"
                           placeholder="<?= e(t('auth.passwordPlaceholder')) ?>"
                           data-rule="required|min:6|max:100">
                    <small class="field-error" data-error-for="password"><?= e($errors['password'] ?? '') ?></small>
                </div>

                <div class="field">
                    <label for="password_confirm"><?= e(t('label.confirm')) ?></label>
                    <input type="password"
                           id="password_confirm"
                           name="password_confirm"
                           placeholder="<?= e(t('auth.confirmPlaceholder')) ?>"
                           data-rule="required|match:password">
                    <small class="field-error" data-error-for="password_confirm"><?= e($errors['password_confirm'] ?? '') ?></small>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-block"><?= e(t('auth.create')) ?></button>
        </form>

        <div class="auth-switch">
            <?= e(t('auth.already')) ?> <a href="<?= BASE_URL ?>/index.php?url=user/login"><?= e(t('auth.submit')) ?></a>
        </div>
    </div>
</section>
