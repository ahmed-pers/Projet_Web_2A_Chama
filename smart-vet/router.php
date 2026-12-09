<?php
/**
 * Only needed if you run the site with PHP's own built-in server
 * (php -S localhost:8000 router.php) instead of XAMPP.
 *
 * XAMPP's Apache executes Smart_Vet.html / owner.html / vet.html as PHP
 * automatically, because of the "AddType application/x-httpd-php .html"
 * line in frontoffice/.htaccess. PHP's built-in server does NOT read
 * .htaccess files at all, so without this router those 3 pages would be
 * sent to the browser as raw, unexecuted PHP source - this router makes
 * the built-in server behave the same way XAMPP does.
 *
 * You do NOT need this file at all if you run the project through XAMPP
 * (the normal/recommended way - see README.md).
 */

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$file = $_SERVER['DOCUMENT_ROOT'] . $path;

if (is_file($file) && pathinfo($file, PATHINFO_EXTENSION) === 'html') {
    require $file;
    return true;
}

// anything else (including real .php files) is handled normally,
// including PHP execution of .php files.
return false;
