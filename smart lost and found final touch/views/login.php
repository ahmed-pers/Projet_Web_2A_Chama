<?php
/**
 * Reference wrapper for the login view.
 * The live source of truth is controllers/AppController.php; this file is not included at runtime.
 */
declare(strict_types=1);

$_GET['action'] = 'login';
require dirname(__DIR__) . '/index.php';
