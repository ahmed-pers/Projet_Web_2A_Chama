<?php
// ----- CONTROLLER PART -----
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../controllers/AnimalController.php';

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
include __DIR__ . '/../partials/header.php';
?>
<p>Admin view: every pet registered in Smart Vet. You can edit or delete any of them.</p>

<?php include __DIR__ . '/../partials/animal-list.php'; ?>

<a class="backlink" href="home.php">&larr; Back to Smart Vet admin home</a>

<?php include __DIR__ . '/../partials/footer.php'; ?>
