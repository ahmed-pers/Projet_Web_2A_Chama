<?php
declare(strict_types=1);

date_default_timezone_set('Africa/Tunis');

return [
    'app_name' => 'Smart Sport',
    'app_subtitle' => 'Sport Random Players — Smart City',
    'version' => '1.0.0-standalone',
    'base_url' => '',
    'backoffice_pin' => 'sport2026',
    'sports' => [
        'Football',
        'Basketball',
        'Volleyball',
        'Handball',
        'Tennis',
        'Padel',
        'Futsal',
    ],
    'niveaux' => [
        'debutant' => 'Débutant',
        'intermediaire' => 'Intermédiaire',
        'avance' => 'Avancé',
        'expert' => 'Expert',
    ],
    'niveau_poids' => [
        'debutant' => 1,
        'intermediaire' => 2,
        'avance' => 3,
        'expert' => 4,
    ],
    'statuts_participation' => [
        'en_attente' => 'En attente',
        'acceptee' => 'Acceptée',
        'refusee' => 'Refusée',
    ],
    'statuts_match' => [
        'a_venir' => 'À venir',
        'en_cours' => 'En cours',
        'complet' => 'Complet',
        'termine' => 'Terminé',
    ],
];
