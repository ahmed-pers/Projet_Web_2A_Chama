<?php
/**
 * Reference wrapper for the notifications view.
 * The live source of truth is controllers/AppController.php; this file is not included at runtime.
 */
declare(strict_types=1);

$_GET['action'] = 'notifications';
require dirname(__DIR__) . '/index.php';
