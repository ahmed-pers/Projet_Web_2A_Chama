<?php
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../helpers/Translator.php';
require_once __DIR__ . '/../controllers/AuthController.php';
require_once __DIR__ . '/../controllers/SettingsController.php';

AuthController::requireLogin();
Translator::init();

$pdo = Database::getConnection();
$controller = new SettingsController($pdo);
$form = $controller->handle();
$errors = $controller->errors;

$pageTitle = traw('settings_title');
$activePage = 'settings';

include __DIR__ . '/../views/partials/header-back.php';
?>
<p class="admin-lede"><?= t('settings_intro') ?></p>

<?php if ($controller->message): ?><div class="alert alert-ok"><?= htmlspecialchars($controller->message) ?></div><?php endif; ?>
<?php if ($controller->error): ?><div class="alert alert-error"><?= htmlspecialchars($controller->error) ?></div><?php endif; ?>

<form method="post" enctype="multipart/form-data" class="settings-form" novalidate>
  <h3><?= t('branding_heading') ?></h3>
  <div class="form-row">
    <label class="field-full<?= isset($errors['site_tagline']) ? ' has-error' : '' ?>"><?= t('tagline_label') ?> <small>(<?= t('tagline_hint') ?>)</small>
      <input type="text" name="site_tagline" value="<?= htmlspecialchars($form['site_tagline']) ?>">
      <?= fieldError($errors, 'site_tagline') ?>
    </label>
  </div>

  <h3><?= t('photos_heading') ?></h3>
  <div class="form-row">
    <label<?= fieldClass($errors, 'site_logo') ?>><?= t('logo_label') ?> <small>(<?= t('logo_hint') ?>)</small>
      <input type="file" name="site_logo">
      <?= fieldError($errors, 'site_logo') ?>
      <span class="current-photo">
        <img src="../<?= htmlspecialchars($form['site_logo']) ?>" alt="">
        <?= t('current_photo') ?>
      </span>
    </label>
    <label<?= fieldClass($errors, 'hero_photo') ?>><?= t('hero_label') ?> <small>(<?= t('hero_hint') ?>)</small>
      <input type="file" name="hero_photo">
      <?= fieldError($errors, 'hero_photo') ?>
      <span class="current-photo">
        <img src="../<?= htmlspecialchars($form['hero_photo']) ?>" alt="">
        <?= t('current_photo') ?>
      </span>
    </label>
  </div>
  <p class="field-hint"><?= t('photo_format_hint') ?></p>

  <h3><?= t('support_contact_heading') ?></h3>
  <div class="form-row">
    <label<?= fieldClass($errors, 'support_email') ?>><?= t('support_email_label') ?>
      <input type="text" name="support_email" value="<?= htmlspecialchars($form['support_email']) ?>">
      <?= fieldError($errors, 'support_email') ?>
    </label>
    <label<?= fieldClass($errors, 'support_phone') ?>><?= t('support_phone_label') ?>
      <input type="text" name="support_phone" value="<?= htmlspecialchars($form['support_phone']) ?>">
      <?= fieldError($errors, 'support_phone') ?>
    </label>
  </div>

  <h3><?= t('colors_heading') ?></h3>
  <div class="form-row">
    <?php foreach (['color_primary', 'color_accent', 'color_gold'] as $colorField): ?>
      <label<?= fieldClass($errors, $colorField) ?>><?= t($colorField . '_label') ?>
        <input type="color" name="<?= $colorField ?>" value="<?= htmlspecialchars($form[$colorField]) ?>">
        <?= fieldError($errors, $colorField) ?>
      </label>
    <?php endforeach; ?>
  </div>

  <h3><?= t('fonts_heading') ?></h3>
  <div class="form-row">
    <?php foreach (['font_heading' => 'heading_font_label', 'font_body' => 'body_font_label'] as $fontField => $labelKey): ?>
      <label<?= fieldClass($errors, $fontField) ?>><?= t($labelKey) ?>
        <select name="<?= $fontField ?>">
          <?php foreach (SettingsModel::FONT_CHOICES as $font): ?>
            <option value="<?= $font ?>"<?= $form[$fontField] === $font ? ' selected' : '' ?>><?= $font ?></option>
          <?php endforeach; ?>
        </select>
        <?= fieldError($errors, $fontField) ?>
      </label>
    <?php endforeach; ?>
  </div>

  <div class="actions-inline">
    <button type="submit"><?= t('save_settings') ?></button>
  </div>
</form>

<?php include __DIR__ . '/../views/partials/footer-back.php'; ?>
