<?php
/**
 * Configuration générale du projet Smart Queue.
 * Modifiez les constantes de connexion si besoin (XAMPP par défaut : root / mot de passe vide).
 */

define('DB_HOST', 'localhost');
define('DB_NAME', 'smart_queue');
define('DB_USER', 'root');
define('DB_PASS', '');

// Les comptes (clients et administrateurs) sont enregistrés dans la table "users".
// Les mots de passe sont hachés avec password_hash() et vérifiés avec password_verify().

// Quelques en-têtes de sécurité simples (le site restera en HTTP sur XAMPP).
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');

// URL de base calculée automatiquement (ex: http://localhost/smart-queue).
$baseUrl = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
define('BASE_URL', $baseUrl === '/' ? '' : rtrim($baseUrl, '/'));

// Fuseau horaire et affichage des erreurs (développement).
date_default_timezone_set('Africa/Tunis');
ini_set('display_errors', '1');
error_reporting(E_ALL);
