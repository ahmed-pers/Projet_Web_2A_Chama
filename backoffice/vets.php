<?php
// ----- CONTROLLER PART -----
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../controllers/AuthController.php';
AuthController::requireLogin();
require_once __DIR__ . '/../controllers/VeterinaireController.php';

$pdo = Database::getConnection();
$controller = new VeterinaireController($pdo);
$veterinaires = $controller->handle();

$message = $controller->message;
$error = $controller->error;
$editing = $controller->editing;
$villes = $controller->villes();
$office = 'back';
$pageTitle = 'Veterinarians';
$activePage = 'vets';

// ----- VIEW PART -----
include __DIR__ . '/../views/partials/header-back.php';
?>
<p>Manage the veterinarians that pet owners can book an appointment with.</p>

<?php include __DIR__ . '/../views/partials/vet-list.php'; ?>

<?php include __DIR__ . '/../views/partials/footer-back.php'; ?>
