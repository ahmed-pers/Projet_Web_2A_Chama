<?php
/**
 * Reference wrapper for the admin backoffice.
 * The live source of truth is controllers/AppController.php; this file is not included at runtime.
 */
declare(strict_types=1);

$_GET['action'] = 'admin';
if (!isset($_GET['section']) || $_GET['section'] === '') $_GET['section'] = 'dashboard';
require dirname(__DIR__) . '/index.php';
