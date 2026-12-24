<?php
/**
 * Reference wrapper for the item-detail view.
 * The live source of truth is controllers/AppController.php; this file is not included at runtime.
 */
declare(strict_types=1);

$_GET['action'] = 'detail';
if (!isset($_GET['id']) || (int) $_GET['id'] <= 0) $_GET['id'] = 1;
require dirname(__DIR__) . '/index.php';
