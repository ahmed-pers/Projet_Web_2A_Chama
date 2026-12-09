<?php
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../helpers/Translator.php';
require_once __DIR__ . '/../controllers/AuthController.php';
require_once __DIR__ . '/../controllers/VeterinaireController.php';

AuthController::requireLogin();
Translator::init();

$pdo = Database::getConnection();
$controller = new VeterinaireController($pdo);
$veterinaires = $controller->handle();

$message = $controller->message;
$error = $controller->error;
$errors = $controller->errors;
$old = $controller->old;
$editing = $controller->editing;
$villes = $controller->villes();

$pageTitle = traw('vets_title');
$activePage = 'vets';

include __DIR__ . '/../views/partials/header-back.php';
?>
<p><?= t('vets_back_intro') ?></p>

<?php include __DIR__ . '/../views/partials/vet-list.php'; ?>

<?php include __DIR__ . '/../views/partials/footer-back.php'; ?>
