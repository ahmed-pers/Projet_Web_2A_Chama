<?php /** Formulaire de prise de ticket. */ ?>
<section class="page-narrow">
    <a class="back-link" href="<?= BASE_URL ?>/index.php"><?= e(t('take.back')) ?></a>

    <div class="page-head">
        <span class="eyebrow"><?= e(t('take.eyebrow')) ?></span>
        <h1><?= e(t('take.title')) ?></h1>
        <p><?= e(t('take.sub')) ?></p>
    </div>

    <?php if (!empty($errors['global'])): ?>
        <div class="alert alert-error"><?= e($errors['global']) ?></div>
    <?php endif; ?>

    <?php if ($linkedUser): ?>
        <div class="alert alert-info">
            <?= e(t('take.prefilled')) ?>
        </div>
    <?php else: ?>
        <p class="form-hint" style="margin-bottom: 16px;">
            <a href="<?= BASE_URL ?>/index.php?url=user/login"><?= e(t('take.login')) ?></a> <?= e(t('take.or')) ?>
            <a href="<?= BASE_URL ?>/index.php?url=user/register"><?= e(t('take.create')) ?></a> <?= e(t('take.keep')) ?>
        </p>
    <?php endif; ?>

    <?php if (empty($services)): ?>
        <div class="empty">
            <p><?= e(t('take.noServices')) ?></p>
        </div>
    <?php else: ?>
        <form method="post"
              action="<?= BASE_URL ?>/index.php?url=queue/store"
              class="card form"
              data-validate
              novalidate>

            <div class="field">
                <label for="service_id"><?= e(t('label.service')) ?></label>
                <select id="service_id" name="service_id" data-rule="required">
                    <option value=""><?= e(t('take.chooseService')) ?></option>
                    <?php foreach ($services as $service): ?>
                        <option value="<?= (int) $service['id'] ?>"
                            <?= (string) ($old['service_id'] ?? '') === (string) $service['id'] ? 'selected' : '' ?>>
                            <?= e($service['name']) ?> <?= e(t('take.perPerson', ['min' => (int) $service['avg_minutes']])) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <small class="field-error" data-error-for="service_id"><?= e($errors['service_id'] ?? '') ?></small>
            </div>

            <div class="field">
                <label for="client_name"><?= e(t('label.name')) ?></label>
                <input type="text"
                       id="client_name"
                       name="client_name"
                       value="<?= e($old['client_name'] ?? '') ?>"
                       placeholder="<?= e(t('take.namePlaceholder')) ?>"
                       data-rule="required|min:3|max:100">
                <small class="field-error" data-error-for="client_name"><?= e($errors['client_name'] ?? '') ?></small>
            </div>

            <div class="field">
                <label for="phone"><?= e(t('label.phone')) ?></label>
                <input type="text"
                       id="phone"
                       name="phone"
                       value="<?= e($old['phone'] ?? '') ?>"
                       placeholder="<?= e(t('take.phonePlaceholder')) ?>"
                       data-rule="required|phone">
                <small class="field-error" data-error-for="phone"><?= e($errors['phone'] ?? '') ?></small>
            </div>

            <button type="submit" class="btn btn-primary btn-block btn-lg"><?= e(t('take.submit')) ?></button>

            <p class="form-note"><?= e(t('take.note')) ?></p>
        </form>
    <?php endif; ?>
</section>
