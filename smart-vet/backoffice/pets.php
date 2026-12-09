<?php
// ----- CONTROLLER PART -----
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../controllers/AuthController.php';
AuthController::requireLogin();
require_once __DIR__ . '/../controllers/AnimalController.php';
require_once __DIR__ . '/../helpers/Translator.php';

Translator::init();

$pdo = Database::getConnection();
$controller = new AnimalController($pdo, 'back');
$animals = $controller->handle();

$message = $controller->message;
$error = $controller->error;
$editing = $controller->editing;
$office = 'back';
$pageTitle = traw('pets_title');
$activePage = 'pets';

// ----- VIEW PART -----
include __DIR__ . '/../views/partials/header-back.php';
?>
<p><?= t('pets_back_intro') ?></p>

<?php include __DIR__ . '/../views/partials/animal-list.php'; ?>

<?php include __DIR__ . '/../views/partials/footer-back.php'; ?>
