<?php
// ----- CONTROLLER PART -----
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../controllers/AuthController.php';
AuthController::requireLogin();
require_once __DIR__ . '/../models/AnimalModel.php';
require_once __DIR__ . '/../models/VeterinaireModel.php';
require_once __DIR__ . '/../models/RendezVousModel.php';
require_once __DIR__ . '/../models/SupportModel.php';

$pdo = Database::getConnection();
$petCount = (new AnimalModel($pdo))->count();
$vetCount = (new VeterinaireModel($pdo))->count();
$rdv = new RendezVousModel($pdo);
$todayCount = $rdv->countToday();
$pendingCount = $rdv->countPending();
$openMessages = (new SupportModel($pdo))->countOpen();

$pageTitle = 'Dashboard';
$activePage = 'dashboard';

// ----- VIEW PART -----
include __DIR__ . '/../views/partials/header-back.php';
?>
<p class="admin-lede">Everything you need to run Smart Vet day to day: pets, appointments, veterinarians, and the messages visitors send from the support page.</p>

<div class="stat-row">
  <div class="stat-card"><div class="value"><?= $petCount ?></div><div class="label">Registered pets</div></div>
  <div class="stat-card"><div class="value"><?= $vetCount ?></div><div class="label">Veterinarians</div></div>
  <div class="stat-card"><div class="value"><?= $todayCount ?></div><div class="label">Appointments today</div></div>
  <div class="stat-card"><div class="value"><?= $pendingCount ?></div><div class="label">Pending appointments</div></div>
</div>

<div class="quick-grid">
  <a class="quick-card" href="pets.php">
    <span class="quick-icon">🐾</span>
    <div><strong>Pets</strong><p>Every registered pet, add / edit / delete, with photos.</p></div>
  </a>
  <a class="quick-card" href="appointments.php">
    <span class="quick-icon">📅</span>
    <div><strong>Appointments</strong><p>All bookings, joined with pet and veterinarian.</p></div>
  </a>
  <a class="quick-card" href="vets.php">
    <span class="quick-icon">🩺</span>
    <div><strong>Veterinarians</strong><p>Manage the clinic's team, with photos.</p></div>
  </a>
  <a class="quick-card" href="messages.php">
    <span class="quick-icon">✉️</span>
    <div><strong>Messages<?php if ($openMessages > 0): ?> <span class="nav-pill"><?= $openMessages ?> open</span><?php endif; ?></strong><p>Support messages, reply by email or SMS.</p></div>
  </a>
  <a class="quick-card" href="settings.php">
    <span class="quick-icon">⚙️</span>
    <div><strong>Settings</strong><p>Colors, fonts, support email and phone number.</p></div>
  </a>
</div>

<?php include __DIR__ . '/../views/partials/footer-back.php'; ?>
