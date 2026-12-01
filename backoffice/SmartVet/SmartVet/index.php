<?php
/**
 * Entry point of the Smart Vet module.
 * This project has no login system, so we just send everyone
 * to the front office home page (where they pick owner or vet).
 */
header('Location: views/frontoffice/home.php');
exit;
