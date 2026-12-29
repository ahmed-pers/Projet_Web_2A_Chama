<?php
declare(strict_types=1);

// Stable, space-free public entry point for the Smart Lost & Found module.
// Keep the feature's own front controller as the destination so its relative
// asset URLs, forms, and redirects continue to resolve within the module.
$action = (string) ($_GET['action'] ?? 'home');
if ($action === 'admin_items') {
    $_GET['action'] = 'admin';
    $_GET['section'] = 'items';
}

$query = $_GET ? '?' . http_build_query($_GET) : '';
header('Location: ../smart%20lost%20and%20found/index.php' . $query, true, 302);
exit;
