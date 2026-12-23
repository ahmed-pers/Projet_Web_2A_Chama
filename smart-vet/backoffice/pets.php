<?php
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../helpers/Translator.php';
require_once __DIR__ . '/../controllers/AuthController.php';
require_once __DIR__ . '/../controllers/AnimalController.php';

AuthController::requireLogin();
Translator::init();

$pdo = Database::getConnection();
$controller = new AnimalController($pdo);
$animals = $controller->handle();

$message = $controller->message;
$error = $controller->error;
$errors = $controller->errors;
$old = $controller->old;
$editing = $controller->editing;

$pageTitle = traw('pets_title');
$activePage = 'pets';

include __DIR__ . '/../views/partials/header-back.php';
?>
<p><?= t('pets_back_intro') ?></p>

<?php include __DIR__ . '/../views/partials/animal-list.php'; ?>

<?php include __DIR__ . '/../views/partials/footer-back.php'; ?>
