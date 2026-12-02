<?php
/**
 * Petites fonctions utilitaires utilisées dans les vues.
 */

// Affiche du texte en échappant les caractères HTML (protection XSS).
function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Libellé lisible d'un statut de ticket.
function status_label($status)
{
    $labels = [
        'waiting' => 'En attente',
        'called'  => 'Appelé',
        'served'  => 'Servi',
        'absent'  => 'Absent',
    ];

    return $labels[$status] ?? $status;
}

// Heure courte à partir d'une date MySQL (ex: 14:05).
function short_time($datetime)
{
    return $datetime ? date('H:i', strtotime($datetime)) : '--:--';
}
