<?php
/**
 * Reference wrapper for the conversations view.
 * The live source of truth is controllers/AppController.php; this file is not included at runtime.
 */
declare(strict_types=1);

$_GET['action'] = 'messages';
require dirname(__DIR__) . '/index.php';
