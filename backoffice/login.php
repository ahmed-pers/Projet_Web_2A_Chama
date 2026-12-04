<?php
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../controllers/AuthController.php';
require_once __DIR__ . '/../models/SettingsModel.php';

// already signed in? skip the login form
if (AuthController::isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

$pdo = Database::getConnection();
$settings = (new SettingsModel($pdo))->get();

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $error = AuthController::attemptLogin($pdo, trim($_POST['username'] ?? ''), $_POST['password'] ?? '');
    if ($error === '') {
        header('Location: dashboard.php');
        exit;
    }
}
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Smart Vet Admin &mdash; Sign in</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=<?= urlencode($settings['font_heading']) ?>:wght@600;700&family=<?= urlencode($settings['font_body']) ?>:wght@400;500;600&display=swap" rel="stylesheet">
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
</head>
<body class="office-back">
<div class="login-shell">
  <div class="login-card">
    <span class="nav-badge login-badge">🐾</span>
    <h1>Smart Vet admin</h1>
    <p class="lead">Sign in to manage pets, veterinarians, appointments and support messages.</p>

    <?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

    <form method="post">
      <label>Username
        <input type="text" name="username" required autofocus value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
      </label>
      <label>Password
        <input type="password" name="password" required>
      </label>
      <button type="submit" class="btn btn-light login-submit">Sign in</button>
    </form>

    <p class="backlink"><a href="../frontoffice/Smart_Vet.html">&larr; Back to the site</a></p>
  </div>
</div>
</body>
</html>
