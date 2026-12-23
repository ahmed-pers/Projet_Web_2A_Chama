<?php
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../helpers/Translator.php';
require_once __DIR__ . '/../controllers/RendezVousController.php';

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

$pageTitle = traw('nav_appointments');
$activePage = 'appointments';

include __DIR__ . '/../views/partials/header.php';
?>
<p><?= t('appts_front_intro') ?></p>

<?php include __DIR__ . '/../views/partials/appointment-list.php'; ?>

<a class="backlink" href="smart-vet.php">&larr; <?= t('back_to_smartvet_home') ?></a>

<?php include __DIR__ . '/../views/partials/footer.php'; ?>
