<?php
// ----- CONTROLLER PART -----
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../controllers/AuthController.php';
AuthController::requireLogin();
require_once __DIR__ . '/../controllers/RendezVousController.php';
require_once __DIR__ . '/../helpers/Translator.php';

Translator::init();

$pdo = Database::getConnection();
$controller = new RendezVousController($pdo);
$appointments = $controller->handle();

$message = $controller->message;
$error = $controller->error;
$editing = $controller->editing;
$animalList = $controller->animals();
$vetList = $controller->veterinaires();
$office = 'back';
$pageTitle = traw('appts_title');
$activePage = 'appointments';

// ----- VIEW PART -----
include __DIR__ . '/../views/partials/header-back.php';
?>
<p><?= t('appts_back_intro') ?></p>

<?php include __DIR__ . '/../views/partials/appointment-list.php'; ?>

<?php include __DIR__ . '/../views/partials/footer-back.php'; ?>
