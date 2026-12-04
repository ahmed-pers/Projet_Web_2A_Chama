<?php
// ----- CONTROLLER PART -----
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../controllers/AuthController.php';
AuthController::requireLogin();
require_once __DIR__ . '/../controllers/AnimalController.php';

$pdo = Database::getConnection();
$controller = new AnimalController($pdo, 'back');
$animals = $controller->handle();

$message = $controller->message;
$error = $controller->error;
$editing = $controller->editing;
$office = 'back';
$pageTitle = 'Pets';
$activePage = 'pets';

// ----- VIEW PART -----
include __DIR__ . '/../views/partials/header-back.php';
?>
<p>Every pet registered by every owner, with edit and delete.</p>

<?php include __DIR__ . '/../views/partials/animal-list.php'; ?>

<?php include __DIR__ . '/../views/partials/footer-back.php'; ?>
