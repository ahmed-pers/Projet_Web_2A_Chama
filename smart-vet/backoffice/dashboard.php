<?php
// ----- CONTROLLER PART -----
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../controllers/AuthController.php';
AuthController::requireLogin();
require_once __DIR__ . '/../models/AnimalModel.php';
require_once __DIR__ . '/../models/VeterinaireModel.php';
require_once __DIR__ . '/../models/RendezVousModel.php';
require_once __DIR__ . '/../models/SupportModel.php';
require_once __DIR__ . '/../helpers/Translator.php';

Translator::init();

$pdo = Database::getConnection();
$petCount = (new AnimalModel($pdo))->count();
$vetCount = (new VeterinaireModel($pdo))->count();
$rdv = new RendezVousModel($pdo);
$todayCount = $rdv->countToday();
$pendingCount = $rdv->countPending();
$openMessages = (new SupportModel($pdo))->countOpen();

$pageTitle = traw('dash_title');
$activePage = 'dashboard';

// ----- VIEW PART -----
include __DIR__ . '/../views/partials/header-back.php';
?>
<p class="admin-lede"><?= t('dash_intro') ?></p>

<div class="stat-row">
  <div class="stat-card"><div class="value"><?= $petCount ?></div><div class="label"><?= t('stat_registered_pets') ?></div></div>
  <div class="stat-card"><div class="value"><?= $vetCount ?></div><div class="label"><?= t('stat_vets') ?></div></div>
  <div class="stat-card"><div class="value"><?= $todayCount ?></div><div class="label"><?= t('stat_appts_today') ?></div></div>
  <div class="stat-card"><div class="value"><?= $pendingCount ?></div><div class="label"><?= t('stat_pending_appts') ?></div></div>
</div>

<div class="quick-grid">
  <a class="quick-card" href="pets.php">
    <span class="quick-icon">🐾</span>
    <div><strong><?= t('nav_pets') ?></strong><p><?= t('card_pets_desc') ?></p></div>
  </a>
  <a class="quick-card" href="appointments.php">
    <span class="quick-icon">📅</span>
    <div><strong><?= t('nav_appointments') ?></strong><p><?= t('card_appts_desc') ?></p></div>
  </a>
  <a class="quick-card" href="vets.php">
    <span class="quick-icon">🩺</span>
    <div><strong><?= t('vets_title') ?></strong><p><?= t('card_vets_desc') ?></p></div>
  </a>
  <a class="quick-card" href="messages.php">
    <span class="quick-icon">✉️</span>
    <div><strong><?= t('nav_messages') ?><?php if ($openMessages > 0): ?> <span class="nav-pill"><?= $openMessages ?></span><?php endif; ?></strong><p><?= t('card_messages_desc') ?></p></div>
  </a>
  <a class="quick-card" href="settings.php">
    <span class="quick-icon">⚙️</span>
    <div><strong><?= t('nav_settings') ?></strong><p><?= t('card_settings_desc') ?></p></div>
  </a>
</div>

<?php include __DIR__ . '/../views/partials/footer-back.php'; ?>
