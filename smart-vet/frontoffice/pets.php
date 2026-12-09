<?php
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../helpers/Translator.php';
require_once __DIR__ . '/../controllers/AnimalController.php';

Translator::init();

$pdo = Database::getConnection();
$controller = new AnimalController($pdo);
$animals = $controller->handle();

$message = $controller->message;
$error = $controller->error;
$errors = $controller->errors;
$old = $controller->old;
$editing = $controller->editing;

$pageTitle = traw('nav_pets');
$activePage = 'pets';

include __DIR__ . '/../views/partials/header.php';
?>
<p><?= t('pets_front_intro') ?></p>

<?php include __DIR__ . '/../views/partials/animal-list.php'; ?>

<a class="backlink" href="owner.php">&larr; <?= t('back_to_owner_space') ?></a>

<?php include __DIR__ . '/../views/partials/footer.php'; ?>
