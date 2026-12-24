<?php
declare(strict_types=1);

date_default_timezone_set('Africa/Tunis');

return [
    'app_name' => 'Smart Sport',
    'db_name' => 'smartcity_sport',
    'sports' => ['Football', 'Basketball', 'Volleyball', 'Handball', 'Tennis', 'Padel', 'Futsal'],
    'niveaux' => [
        'debutant' => 'Beginner',
        'intermediaire' => 'Intermediate',
        'avance' => 'Advanced',
        'expert' => 'Expert',
    ],
    'niveau_poids' => [
        'debutant' => 1,
        'intermediaire' => 2,
        'avance' => 3,
        'expert' => 4,
    ],
    'statuts_participation' => [
        'en_attente' => 'Pending',
        'acceptee' => 'Accepted',
        'refusee' => 'Declined',
    ],
    'statuts_match' => [
        'a_venir' => 'Upcoming',
        'en_cours' => 'In progress',
        'complet' => 'Full',
        'termine' => 'Finished',
    ],
    'gouvernorats' => [
        'Tunis' => ['lat' => 36.8065, 'lng' => 10.1815, 'zoom' => 12],
        'Ariana' => ['lat' => 36.8665, 'lng' => 10.1647, 'zoom' => 12],
        'Manouba' => ['lat' => 36.8080, 'lng' => 10.0972, 'zoom' => 12],
        'Ben Arous' => ['lat' => 36.7531, 'lng' => 10.2189, 'zoom' => 12],
        'Nabeul' => ['lat' => 36.4561, 'lng' => 10.7376, 'zoom' => 11],
        'Bizerte' => ['lat' => 37.2744, 'lng' => 9.8739, 'zoom' => 11],
        'Sousse' => ['lat' => 35.8256, 'lng' => 10.6369, 'zoom' => 12],
        'Monastir' => ['lat' => 35.7643, 'lng' => 10.8113, 'zoom' => 12],
        'Mahdia' => ['lat' => 35.5047, 'lng' => 11.0622, 'zoom' => 11],
        'Sfax' => ['lat' => 34.7406, 'lng' => 10.7603, 'zoom' => 12],
        'Gabès' => ['lat' => 33.8815, 'lng' => 10.0982, 'zoom' => 11],
        'Médenine' => ['lat' => 33.3549, 'lng' => 10.5055, 'zoom' => 10],
        'Zarzis' => ['lat' => 33.5040, 'lng' => 11.1122, 'zoom' => 12],
        'Tataouine' => ['lat' => 32.9297, 'lng' => 10.4518, 'zoom' => 10],
        'Kairouan' => ['lat' => 35.6781, 'lng' => 10.0963, 'zoom' => 11],
        'Kasserine' => ['lat' => 35.1676, 'lng' => 8.8365, 'zoom' => 11],
        'Gafsa' => ['lat' => 34.4250, 'lng' => 8.7842, 'zoom' => 11],
        'Tozeur' => ['lat' => 33.9197, 'lng' => 8.1335, 'zoom' => 11],
        'Kebili' => ['lat' => 33.7044, 'lng' => 8.9690, 'zoom' => 10],
        'Jendouba' => ['lat' => 36.5011, 'lng' => 8.7802, 'zoom' => 11],
        'Béja' => ['lat' => 36.7256, 'lng' => 9.1817, 'zoom' => 11],
        'Le Kef' => ['lat' => 36.1742, 'lng' => 8.7049, 'zoom' => 11],
        'Siliana' => ['lat' => 36.0849, 'lng' => 9.3708, 'zoom' => 11],
        'Zaghouan' => ['lat' => 36.4029, 'lng' => 10.1429, 'zoom' => 11],
        'Sidi Bouzid' => ['lat' => 35.0382, 'lng' => 9.4849, 'zoom' => 11],
    ],
];
