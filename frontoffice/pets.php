<?php
// ----- CONTROLLER PART -----
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../controllers/AnimalController.php';
require_once __DIR__ . '/../helpers/Translator.php';

Translator::init();

$pdo = Database::getConnection();
$controller = new AnimalController($pdo, 'front');
$animals = $controller->handle();

$message = $controller->message;
$error = $controller->error;
$editing = $controller->editing;
$office = 'front';
$pageTitle = traw('nav_pets');
$activePage = 'pets';

// ----- VIEW PART -----
include __DIR__ . '/../views/partials/header.php';
?>
<p><?= t('pets_front_intro') ?></p>

<?php include __DIR__ . '/../views/partials/animal-list.php'; ?>

<a class="backlink" href="owner.html">&larr; <?= t('back_to_owner_space') ?></a>

<?php include __DIR__ . '/../views/partials/footer.php'; ?>
