<?php
// ----- CONTROLLER PART -----
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../controllers/AuthController.php';
AuthController::requireLogin();
require_once __DIR__ . '/../controllers/SettingsController.php';
require_once __DIR__ . '/../models/SettingsModel.php';
require_once __DIR__ . '/../helpers/Translator.php';

Translator::init();

$pdo = Database::getConnection();
$controller = new SettingsController($pdo);
$settings = $controller->handle();

$pageTitle = traw('settings_title');
$activePage = 'settings';

// ----- VIEW PART -----
include __DIR__ . '/../views/partials/header-back.php';
?>
<p class="admin-lede"><?= t('settings_intro') ?></p>

<?php if ($controller->message): ?><div class="alert alert-ok"><?= htmlspecialchars($controller->message) ?></div><?php endif; ?>
<?php if ($controller->error): ?><div class="alert alert-error"><?= htmlspecialchars($controller->error) ?></div><?php endif; ?>

<form method="post" enctype="multipart/form-data" class="settings-form">
  <h3><?= t('branding_heading') ?></h3>
  <div class="form-row">
    <label style="flex:1 1 100%"><?= t('tagline_label') ?> <small>(<?= t('tagline_hint') ?>)</small>
      <input type="text" name="site_tagline" value="<?= htmlspecialchars($settings['site_tagline']) ?>">
    </label>
  </div>

  <h3><?= t('photos_heading') ?></h3>
  <div class="form-row">
    <label><?= t('logo_label') ?> <small>(<?= t('logo_hint') ?>)</small>
      <input type="file" name="site_logo" accept="image/jpeg,image/png,image/webp,image/gif">
      <span class="current-photo">
        <img src="../<?= htmlspecialchars($settings['site_logo']) ?>" alt="">
        <?= t('current_photo') ?>
      </span>
    </label>
    <label><?= t('hero_label') ?> <small>(<?= t('hero_hint') ?>)</small>
      <input type="file" name="hero_photo" accept="image/jpeg,image/png,image/webp,image/gif">
      <span class="current-photo">
        <img src="../<?= htmlspecialchars($settings['hero_photo']) ?>" alt="">
        <?= t('current_photo') ?>
      </span>
    </label>
  </div>
  <p class="field-hint"><?= t('photo_format_hint') ?></p>

  <h3><?= t('support_contact_heading') ?></h3>
  <div class="form-row">
    <label><?= t('support_email_label') ?>
      <input type="email" name="support_email" required value="<?= htmlspecialchars($settings['support_email']) ?>">
    </label>
    <label><?= t('support_phone_label') ?>
      <input type="text" name="support_phone" required value="<?= htmlspecialchars($settings['support_phone']) ?>">
    </label>
  </div>

  <h3><?= t('colors_heading') ?></h3>
  <div class="form-row">
    <label><?= t('color_primary_label') ?>
      <input type="color" name="color_primary" value="<?= htmlspecialchars($settings['color_primary']) ?>">
    </label>
    <label><?= t('color_accent_label') ?>
      <input type="color" name="color_accent" value="<?= htmlspecialchars($settings['color_accent']) ?>">
    </label>
    <label><?= t('color_gold_label') ?>
      <input type="color" name="color_gold" value="<?= htmlspecialchars($settings['color_gold']) ?>">
    </label>
  </div>

  <h3><?= t('fonts_heading') ?></h3>
  <div class="form-row">
    <label><?= t('heading_font_label') ?>
      <select name="font_heading">
        <?php foreach (SettingsModel::FONT_CHOICES as $f): ?>
          <option value="<?= $f ?>" <?= $settings['font_heading'] === $f ? 'selected' : '' ?>><?= $f ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label><?= t('body_font_label') ?>
      <select name="font_body">
        <?php foreach (SettingsModel::FONT_CHOICES as $f): ?>
          <option value="<?= $f ?>" <?= $settings['font_body'] === $f ? 'selected' : '' ?>><?= $f ?></option>
        <?php endforeach; ?>
      </select>
    </label>
  </div>

  <div class="actions-inline">
    <button type="submit"><?= t('save_settings') ?></button>
  </div>
</form>

<?php include __DIR__ . '/../views/partials/footer-back.php'; ?>
