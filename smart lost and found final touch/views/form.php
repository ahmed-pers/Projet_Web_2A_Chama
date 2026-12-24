<?php
/**
 * Reference wrapper for the item form (create/edit depending on ?id).
 * The live source of truth is controllers/AppController.php; this file is not included at runtime.
 */
declare(strict_types=1);

if (isset($_GET['id']) && (int) $_GET['id'] > 0) {
    $_GET['action'] = 'edit';
} else {
    $_GET['action'] = 'create';
    if (!isset($_GET['type'])) $_GET['type'] = 'lost';
}
require dirname(__DIR__) . '/index.php';
