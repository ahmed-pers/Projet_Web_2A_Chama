<?php

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$file = $_SERVER['DOCUMENT_ROOT'] . $path;

if (is_file($file) && pathinfo($file, PATHINFO_EXTENSION) === 'html') {
    require $file;
    return true;
}

return false;
