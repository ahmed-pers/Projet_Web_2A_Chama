<?php
/**
 * Reference wrapper for the current user's items view.
 * The live source of truth is controllers/AppController.php; this file is not included at runtime.
 */
declare(strict_types=1);

$_GET['action'] = 'my_items';
require dirname(__DIR__) . '/index.php';
