<?php
// ----- CONTROLLER PART -----
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../controllers/RendezVousController.php';

$pdo = Database::getConnection();
$controller = new RendezVousController($pdo);
$appointments = $controller->handle();

$message = $controller->message;
$error = $controller->error;
$editing = $controller->editing;
$animalList = $controller->animals();
$vetList = $controller->veterinaires();
$office = 'back';
$pageTitle = 'Appointments';
$activePage = 'appointments';

// ----- VIEW PART -----
include __DIR__ . '/../partials/header.php';
?>
<p>Admin view: every appointment, for every pet and every veterinarian.</p>

<?php include __DIR__ . '/../partials/appointment-list.php'; ?>

<a class="backlink" href="home.php">&larr; Back to Smart Vet admin home</a>

<?php include __DIR__ . '/../partials/footer.php'; ?>
