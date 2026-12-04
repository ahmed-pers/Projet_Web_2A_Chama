<?php
// ----- CONTROLLER PART -----
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../controllers/RendezVousController.php';

$pdo = Database::getConnection();
$controller = new RendezVousController($pdo);
$appointments = $controller->handle();

$message = $controller->message;
$error = $controller->error;
$editing = $controller->editing;
$animalList = $controller->animals();
$vetList = $controller->veterinaires();
$office = 'front';
$pageTitle = 'Appointments';
$activePage = 'appointments';

// ----- VIEW PART -----
include __DIR__ . '/../views/partials/header.php';
?>
<p>Book an appointment for one of your pets with one of our veterinarians.</p>

<?php include __DIR__ . '/../views/partials/appointment-list.php'; ?>

<a class="backlink" href="Smart_Vet.html">&larr; Back to Smart Vet home</a>

<?php include __DIR__ . '/../views/partials/footer.php'; ?>
