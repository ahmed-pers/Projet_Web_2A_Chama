<?php
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../helpers/Translator.php';
require_once __DIR__ . '/../models/SettingsModel.php';
require_once __DIR__ . '/../controllers/AuthController.php';

Translator::init();

if (AuthController::isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

$pdo = Database::getConnection();
$settings = (new SettingsModel($pdo))->get();

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $errors = AuthController::attemptLogin($pdo, trim($_POST['username'] ?? ''), $_POST['password'] ?? '');
    if ($errors === []) {
        header('Location: dashboard.php');
        exit;
    }
}

function langLinkLogin(string $code): string
{
    $q = $_GET;
    $q['lang'] = $code;
    return '?' . http_build_query($q);
}
?><!DOCTYPE html>
<html lang="<?= Translator::lang() ?>" dir="<?= Translator::dir() ?>">
<head>
<meta charset="UTF-8">
<title>Smart Vet Admin &mdash; Sign in</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=<?= urlencode($settings['font_heading']) ?>:wght@600;700&family=<?= urlencode($settings['font_body']) ?>:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="icon" href="../<?= htmlspecialchars($settings['site_logo'] ?? 'assets/img/smart-vet.png') ?>">
<link rel="stylesheet" href="../assets/css/theme.css">
<style>
:root {
  --mb-navy: <?= htmlspecialchars($settings['color_primary']) ?>;
  --mb-teal: <?= htmlspecialchars($settings['color_accent']) ?>;
  --mb-gold: <?= htmlspecialchars($settings['color_gold']) ?>;
  --font-heading: '<?= htmlspecialchars($settings['font_heading']) ?>', sans-serif;
  --font-body: '<?= htmlspecialchars($settings['font_body']) ?>', sans-serif;
}
</style>
<script>
(function(){try{if(localStorage.getItem('mb-theme')==='dark'){document.documentElement.setAttribute('data-theme','dark');}}catch(e){}})();
</script>
</head>
<body class="office-back">
<div class="login-shell">
  <div class="login-card">
    <div class="topbar-utility login-utility">
      <button type="button" class="icon-btn" onclick="mbToggleTheme()" title="<?= t('toggle_theme') ?>" aria-label="<?= t('toggle_theme') ?>">🌓</button>
      <div class="lang-dropdown">
        <button type="button" id="langBtn" class="icon-btn" onclick="mbToggleLangMenu(event)" title="<?= t('language_label') ?>" aria-label="<?= t('language_label') ?>">🌐</button>
        <div id="langMenu" class="lang-dropdown-list">
          <a href="<?= langLinkLogin('en') ?>" class="<?= Translator::lang() === 'en' ? 'active' : '' ?>">🇬🇧 English</a>
          <a href="<?= langLinkLogin('fr') ?>" class="<?= Translator::lang() === 'fr' ? 'active' : '' ?>">🇫🇷 Français</a>
          <a href="<?= langLinkLogin('ar') ?>" class="<?= Translator::lang() === 'ar' ? 'active' : '' ?>">🇹🇳 العربية</a>
        </div>
      </div>
    </div>
    <img class="brand-logo login-badge" src="../<?= htmlspecialchars($settings['site_logo'] ?? 'assets/img/smart-vet.png') ?>" alt="Smart Vet">
    <h1><?= t('admin_title') ?></h1>
    <p class="lead"><?= t('admin_subtitle') ?></p>

    <?php if (isset($errors['form'])): ?><div class="alert alert-error"><?= htmlspecialchars($errors['form']) ?></div><?php endif; ?>

    <form method="post" novalidate>
      <label<?= fieldClass($errors, 'username') ?>><?= t('field_username') ?>
        <input type="text" name="username" autofocus value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
        <?= fieldError($errors, 'username') ?>
      </label>
      <label<?= fieldClass($errors, 'password') ?>><?= t('field_password') ?>
        <input type="password" name="password">
        <?= fieldError($errors, 'password') ?>
      </label>
      <button type="submit" class="btn btn-light login-submit"><?= t('sign_in') ?></button>
    </form>

    <p class="backlink login-back"><a href="../frontoffice/smart-vet.php">&larr; <?= t('back_to_site') ?></a></p>
  </div>
</div>
<script src="../assets/js/theme.js"></script>
</body>
</html>
