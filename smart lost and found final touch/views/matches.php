<?php
/**
 * Reference wrapper for the suggested matches view.
 * The live source of truth is controllers/AppController.php; this file is not included at runtime.
 */
declare(strict_types=1);

$_GET['action'] = 'matches';
require dirname(__DIR__) . '/index.php';
