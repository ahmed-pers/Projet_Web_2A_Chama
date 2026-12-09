<?php
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../helpers/Translator.php';
require_once __DIR__ . '/../controllers/AuthController.php';
require_once __DIR__ . '/../controllers/RendezVousController.php';

AuthController::requireLogin();
Translator::init();

$pdo = Database::getConnection();
$controller = new RendezVousController($pdo);
$appointments = $controller->handle();

$message = $controller->message;
$error = $controller->error;
$errors = $controller->errors;
$old = $controller->old;
$editing = $controller->editing;
$animalList = $controller->animals();
$vetList = $controller->veterinaires();

$pageTitle = traw('appts_title');
$activePage = 'appointments';

include __DIR__ . '/../views/partials/header-back.php';
?>
<p><?= t('appts_back_intro') ?></p>

<?php include __DIR__ . '/../views/partials/appointment-list.php'; ?>

<?php include __DIR__ . '/../views/partials/footer-back.php'; ?>
