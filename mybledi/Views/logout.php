<?php
require_once __DIR__ . '/../Controllers/Auth.php';
Auth::logout();
header('Location: login.php');
exit;
