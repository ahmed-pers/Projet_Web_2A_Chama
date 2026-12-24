<?php
/**
 * Reference wrapper for the user dashboard view.
 * The live source of truth is controllers/AppController.php; this file is not included at runtime.
 */
declare(strict_types=1);

$_GET['action'] = 'dashboard';
require dirname(__DIR__) . '/index.php';
