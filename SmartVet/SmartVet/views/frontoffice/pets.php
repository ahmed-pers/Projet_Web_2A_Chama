<?php
// ----- CONTROLLER PART -----
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../controllers/AnimalController.php';

$pdo = Database::getConnection();
$controller = new AnimalController($pdo, 'front');
$animals = $controller->handle();

$message = $controller->message;
$error = $controller->error;
$editing = $controller->editing;
$office = 'front';
$pageTitle = 'My pets';
$activePage = 'pets';

// ----- VIEW PART -----
include __DIR__ . '/../partials/header.php';
?>
<p>Add your animals here, and keep their information up to date. This list is shared by every pet owner for now (there is no login system in this project).</p>

<?php include __DIR__ . '/../partials/animal-list.php'; ?>

<a class="backlink" href="home.php#home">&larr; Back to Smart Vet home</a>

<?php include __DIR__ . '/../partials/footer.php'; ?>
