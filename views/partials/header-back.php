<?php
/**
 * Shared top of every BACK OFFICE page (dashboard, pets, appointments, vets,
 * messages, settings). Deliberately looks nothing like the front office:
 * a dark sidebar instead of a top navbar, so the admin always knows which
 * side of the site they are on.
 *
 * Variables expected before this file is included:
 *   $pageTitle   (string) e.g. "Pets"
 *   $activePage  (string) 'dashboard'|'pets'|'appointments'|'vets'|'messages'|'settings'
 *
 * This file ALSO enforces the login: every back office page becomes
 * protected just by including this file.
 */
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../controllers/AuthController.php';
require_once __DIR__ . '/../../models/SettingsModel.php';
require_once __DIR__ . '/../../models/SupportModel.php';

AuthController::requireLogin();

$pdo = Database::getConnection();
$settings = (new SettingsModel($pdo))->get();
$openMessages = (new SupportModel($pdo))->countOpen();

$activePage = $activePage ?? '';
function navBack($name, $activePage)
{
    return $name === $activePage ? ' class="active"' : '';
}
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Smart Vet admin - <?= htmlspecialchars($pageTitle) ?></title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=<?= urlencode($settings['font_heading']) ?>:wght@600;700&family=<?= urlencode($settings['font_body']) ?>:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/theme.css">
<style>
:root {
  --mb-navy: <?= htmlspecialchars($settings['color_primary']) ?>;
  --mb-teal: <?= htmlspecialchars($settings['color_accent']) ?>;
  --mb-gold: <?= htmlspecialchars($settings['color_gold']) ?>;
  --font-heading: '<?= htmlspecialchars($settings['font_heading']) ?>', "Segoe UI", sans-serif;
  --font-body: '<?= htmlspecialchars($settings['font_body']) ?>', "Segoe UI", sans-serif;
}
</style>
</head>
<body class="office-back">

<div class="admin-shell">
  <aside class="admin-sidebar">
    <div class="admin-brand">
      <span class="nav-badge">🐾</span>
      <div><strong>MyBledi</strong><small>Smart Vet admin</small></div>
    </div>

    <nav class="admin-nav">
      <a href="dashboard.php"<?= navBack('dashboard', $activePage) ?>><span>📊</span> Dashboard</a>
      <a href="pets.php"<?= navBack('pets', $activePage) ?>><span>🐾</span> Pets</a>
      <a href="appointments.php"<?= navBack('appointments', $activePage) ?>><span>📅</span> Appointments</a>
      <a href="vets.php"<?= navBack('vets', $activePage) ?>><span>🩺</span> Veterinarians</a>
      <a href="messages.php"<?= navBack('messages', $activePage) ?>>
        <span>✉️</span> Messages
        <?php if ($openMessages > 0): ?><span class="nav-pill"><?= $openMessages ?></span><?php endif; ?>
      </a>
      <a href="settings.php"<?= navBack('settings', $activePage) ?>><span>⚙️</span> Settings</a>
    </nav>

    <div class="admin-sidebar-foot">
      <div class="admin-whoami">Signed in as<br><strong><?= htmlspecialchars($_SESSION['admin_username'] ?? 'admin') ?></strong></div>
      <a class="btn btn-outline btn-block" href="logout.php">Log out</a>
      <a class="backlink" href="../frontoffice/Smart_Vet.html">&larr; Open the front office</a>
    </div>
  </aside>

  <main class="admin-main">
    <div class="page-head"><h1><?= htmlspecialchars($pageTitle) ?></h1></div>
