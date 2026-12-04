<?php
// ----- CONTROLLER PART -----
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../controllers/AuthController.php';
AuthController::requireLogin();
require_once __DIR__ . '/../controllers/SettingsController.php';
require_once __DIR__ . '/../models/SettingsModel.php';

$pdo = Database::getConnection();
$controller = new SettingsController($pdo);
$settings = $controller->handle();

$pageTitle = 'Settings';
$activePage = 'settings';

// ----- VIEW PART -----
include __DIR__ . '/../views/partials/header-back.php';
?>
<p class="admin-lede">This controls the whole site: the front office pages read these values too, so changing a color or a font here updates everything, everywhere &mdash; no code to touch.</p>

<?php if ($controller->message): ?><div class="alert alert-ok"><?= htmlspecialchars($controller->message) ?></div><?php endif; ?>
<?php if ($controller->error): ?><div class="alert alert-error"><?= htmlspecialchars($controller->error) ?></div><?php endif; ?>

<form method="post" class="settings-form">
  <h3>Branding</h3>
  <div class="form-row">
    <label style="flex:1 1 100%">Tagline <small>(shown under the logo on the home page)</small>
      <input type="text" name="site_tagline" value="<?= htmlspecialchars($settings['site_tagline']) ?>">
    </label>
  </div>

  <h3>Support contact</h3>
  <div class="form-row">
    <label>Support email
      <input type="email" name="support_email" required value="<?= htmlspecialchars($settings['support_email']) ?>">
    </label>
    <label>Support phone
      <input type="text" name="support_phone" required value="<?= htmlspecialchars($settings['support_phone']) ?>">
    </label>
  </div>

  <h3>Colors</h3>
  <div class="form-row">
    <label>Primary (navy)
      <input type="color" name="color_primary" value="<?= htmlspecialchars($settings['color_primary']) ?>">
    </label>
    <label>Accent (teal)
      <input type="color" name="color_accent" value="<?= htmlspecialchars($settings['color_accent']) ?>">
    </label>
    <label>Highlight (gold)
      <input type="color" name="color_gold" value="<?= htmlspecialchars($settings['color_gold']) ?>">
    </label>
  </div>

  <h3>Fonts</h3>
  <div class="form-row">
    <label>Heading font
      <select name="font_heading">
        <?php foreach (SettingsModel::FONT_CHOICES as $f): ?>
          <option value="<?= $f ?>" <?= $settings['font_heading'] === $f ? 'selected' : '' ?>><?= $f ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Body font
      <select name="font_body">
        <?php foreach (SettingsModel::FONT_CHOICES as $f): ?>
          <option value="<?= $f ?>" <?= $settings['font_body'] === $f ? 'selected' : '' ?>><?= $f ?></option>
        <?php endforeach; ?>
      </select>
    </label>
  </div>

  <div class="actions-inline">
    <button type="submit">Save settings</button>
  </div>
</form>

<?php include __DIR__ . '/../views/partials/footer-back.php'; ?>
