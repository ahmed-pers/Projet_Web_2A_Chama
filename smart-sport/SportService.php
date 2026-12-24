<?php
declare(strict_types=1);

require_once __DIR__ . '/database.php';
require_once __DIR__ . '/TeamBalancer.php';

/** Pure SQL/PDO data & validation layer for the MyBledi Smart Sport upgrade. */
final class SportService
{
    private PDO $db;
    private array $config;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? SportDatabase::get();
        $this->config = require __DIR__ . '/config.php';
    }

    public function config(): array
    {
        return $this->config;
    }

    // ---------------------------------------------------------------- status

    public function syncStatuses(): void
    {
        $this->db->exec("
            UPDATE matchs
            SET statut = 'termine'
            WHERE statut <> 'termine'
              AND TIMESTAMP(date_match, heure_fin) < NOW()
        ");
        $this->db->exec("
            UPDATE matchs
            SET statut = 'en_cours'
            WHERE statut IN ('a_venir', 'complet')
              AND TIMESTAMP(date_match, heure_debut) <= NOW()
              AND TIMESTAMP(date_match, heure_fin) >= NOW()
        ");
        $this->db->exec("
            UPDATE matchs m
            SET m.statut = CASE
                WHEN (
                    SELECT COUNT(*) FROM participations p
                    WHERE p.id_match = m.id_match AND p.statut = 'acceptee'
                ) >= m.nombre_joueurs THEN 'complet'
                ELSE 'a_venir'
            END
            WHERE m.statut IN ('a_venir', 'complet')
              AND TIMESTAMP(m.date_match, m.heure_debut) > NOW()
        ");
    }

    public function isPast(array $match): bool
    {
        try {
            return new DateTimeImmutable((string) $match['date_match'] . ' ' . (string) $match['heure_fin'])
                < new DateTimeImmutable('now');
        } catch (Throwable) {
            return true;
        }
    }

    // ---------------------------------------------------------------- matchs

    public function getMatchs(array $filters = [], bool $onlyUpcoming = false): array
    {
        $this->syncStatuses();
        $sql = "
            SELECT
                m.id_match, m.id_stadium, m.sport, m.date_match, m.heure_debut, m.heure_fin,
                m.nombre_joueurs, m.statut,
                s.nom_stadium, s.adresse AS adresse_stadium, s.capacite AS capacite_stadium,
                s.gouvernorat, s.ville, s.latitude, s.longitude,
                COUNT(CASE WHEN p.statut = 'acceptee' THEN 1 END) AS inscrits_acceptes,
                COUNT(CASE WHEN p.statut = 'en_attente' THEN 1 END) AS inscrits_attente,
                GREATEST(0, m.nombre_joueurs - COUNT(CASE WHEN p.statut = 'acceptee' THEN 1 END)) AS places_restantes
            FROM matchs m
            LEFT JOIN stadiums s ON s.id_stadium = m.id_stadium
            LEFT JOIN participations p ON p.id_match = m.id_match
            WHERE 1 = 1
        ";
        $params = [];

        if ($onlyUpcoming) {
            $sql .= " AND TIMESTAMP(m.date_match, m.heure_fin) >= NOW() AND m.statut <> 'termine' ";
        }
        if (!empty($filters['sport'])) {
            $sql .= " AND m.sport = :sport ";
            $params[':sport'] = $filters['sport'];
        }
        if (!empty($filters['statut'])) {
            $sql .= " AND m.statut = :statut ";
            $params[':statut'] = $filters['statut'];
        }
        if (!empty($filters['id_stadium'])) {
            $sql .= " AND m.id_stadium = :id_stadium ";
            $params[':id_stadium'] = (int) $filters['id_stadium'];
        }
        if (!empty($filters['date_match'])) {
            $sql .= " AND m.date_match = :date_match ";
            $params[':date_match'] = $filters['date_match'];
        }
        if (!empty($filters['q'])) {
            $sql .= " AND (m.sport LIKE :q1 OR s.nom_stadium LIKE :q2 OR s.adresse LIKE :q3 OR s.ville LIKE :q4) ";
            $like = '%' . $filters['q'] . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
            $params[':q4'] = $like;
        }

        $sql .= "
            GROUP BY
                m.id_match, m.id_stadium, m.sport, m.date_match, m.heure_debut, m.heure_fin,
                m.nombre_joueurs, m.statut, s.nom_stadium, s.adresse, s.capacite,
                s.gouvernorat, s.ville, s.latitude, s.longitude
            ORDER BY m.date_match ASC, m.heure_debut ASC
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function findMatch(int $id): ?array
    {
        $this->syncStatuses();
        $stmt = $this->db->prepare("
            SELECT
                m.*,
                s.nom_stadium, s.adresse AS adresse_stadium, s.capacite AS capacite_stadium,
                s.gouvernorat, s.ville, s.latitude, s.longitude,
                COUNT(CASE WHEN p.statut = 'acceptee' THEN 1 END) AS inscrits_acceptes,
                COUNT(CASE WHEN p.statut = 'en_attente' THEN 1 END) AS inscrits_attente,
                GREATEST(0, m.nombre_joueurs - COUNT(CASE WHEN p.statut = 'acceptee' THEN 1 END)) AS places_restantes
            FROM matchs m
            LEFT JOIN stadiums s ON s.id_stadium = m.id_stadium
            LEFT JOIN participations p ON p.id_match = m.id_match
            WHERE m.id_match = :id
            GROUP BY
                m.id_match, m.id_stadium, m.sport, m.date_match, m.heure_debut, m.heure_fin,
                m.nombre_joueurs, m.statut, m.created_at, m.updated_at,
                s.id_stadium, s.nom_stadium, s.adresse, s.capacite, s.gouvernorat, s.ville, s.latitude, s.longitude
        ");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function createMatch(array $data): int
    {
        $stmt = $this->db->prepare("
            INSERT INTO matchs (id_stadium, sport, date_match, heure_debut, heure_fin, nombre_joueurs, statut)
            VALUES (:id_stadium, :sport, :date_match, :heure_debut, :heure_fin, :nombre_joueurs, 'a_venir')
        ");
        $stmt->execute([
            ':id_stadium' => !empty($data['id_stadium']) ? (int) $data['id_stadium'] : null,
            ':sport' => trim((string) $data['sport']),
            ':date_match' => trim((string) $data['date_match']),
            ':heure_debut' => $this->normalizeTime($data['heure_debut'] ?? ''),
            ':heure_fin' => $this->normalizeTime($data['heure_fin'] ?? ''),
            ':nombre_joueurs' => (int) $data['nombre_joueurs'],
        ]);
        $id = (int) $this->db->lastInsertId();
        $this->syncStatuses();
        return $id;
    }

    public function updateMatch(int $id, array $data): bool
    {
        $stmt = $this->db->prepare("
            UPDATE matchs
            SET id_stadium = :id_stadium, sport = :sport, date_match = :date_match,
                heure_debut = :heure_debut, heure_fin = :heure_fin, nombre_joueurs = :nombre_joueurs
            WHERE id_match = :id
        ");
        $ok = $stmt->execute([
            ':id_stadium' => !empty($data['id_stadium']) ? (int) $data['id_stadium'] : null,
            ':sport' => trim((string) $data['sport']),
            ':date_match' => trim((string) $data['date_match']),
            ':heure_debut' => $this->normalizeTime($data['heure_debut'] ?? ''),
            ':heure_fin' => $this->normalizeTime($data['heure_fin'] ?? ''),
            ':nombre_joueurs' => (int) $data['nombre_joueurs'],
            ':id' => $id,
        ]);
        $this->syncStatuses();
        return $ok;
    }

    public function deleteMatch(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM matchs WHERE id_match = :id');
        return $stmt->execute([':id' => $id]);
    }

    public function validateMatchPayload(array $post, bool $checkNotPast, bool $checkAccepted = false): array
    {
        $errors = [];
        $sport = trim((string) ($post['sport'] ?? ''));
        $stadiumId = (int) ($post['id_stadium'] ?? 0);
        $date = trim((string) ($post['date_match'] ?? ''));
        $start = trim((string) ($post['heure_debut'] ?? ''));
        $end = trim((string) ($post['heure_fin'] ?? ''));
        $players = filter_var($post['nombre_joueurs'] ?? null, FILTER_VALIDATE_INT);

        if ($sport === '') {
            $errors['sport'] = 'Please choose a sport.';
        } elseif (!in_array($sport, $this->config['sports'], true)) {
            $errors['sport'] = 'Invalid sport selection.';
        }
        if ($stadiumId <= 0) {
            $errors['id_stadium'] = 'Please choose a stadium.';
        }
        $dateObj = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if (!$dateObj || $dateObj->format('Y-m-d') !== $date) {
            $errors['date_match'] = 'Invalid date format (YYYY-MM-DD).';
        } elseif ($checkNotPast && $dateObj < new DateTimeImmutable('today')) {
            $errors['date_match'] = 'The match date cannot be in the past.';
        }

        $startObj = $this->parseTime($start);
        $endObj = $this->parseTime($end);
        if (!$startObj) {
            $errors['heure_debut'] = 'Invalid start time.';
        }
        if (!$endObj) {
            $errors['heure_fin'] = 'Invalid end time.';
        }
        if ($startObj && $endObj && $endObj <= $startObj) {
            $errors['heure_fin'] = 'End time must be strictly after start time.';
        }
        if ($players === false || $players < 2 || $players > 100) {
            $errors['nombre_joueurs'] = 'Number of players must be between 2 and 100.';
        }

        if ($stadiumId > 0) {
            $stadium = $this->findStadium($stadiumId);
            if (!$stadium) {
                $errors['id_stadium'] = 'The selected stadium does not exist.';
            } elseif ($players !== false && $players > (int) $stadium['capacite']) {
                $errors['nombre_joueurs'] = "Players ({$players}) exceed the stadium capacity ({$stadium['capacite']}).";
            }
        }
        if ($checkAccepted && $players !== false && isset($post['id_match'])) {
            $accepted = $this->countAcceptedForMatch((int) $post['id_match']);
            if ($players < $accepted) {
                $errors['nombre_joueurs'] = "Cannot set {$players} players: {$accepted} participant(s) are already accepted.";
            }
        }
        return $errors;
    }

    // --------------------------------------------------------------- stadiums

    public function getStadiums(array $filters = []): array
    {
        $sql = "
            SELECT
                s.id_stadium, s.nom_stadium, s.adresse, s.gouvernorat, s.ville,
                s.latitude, s.longitude, s.capacite, s.created_at,
                COUNT(DISTINCT m.id_match) AS total_matchs,
                COUNT(DISTINCT CASE WHEN p.statut = 'acceptee' THEN p.id_participation END) AS total_participants_acceptes
            FROM stadiums s
            LEFT JOIN matchs m ON m.id_stadium = s.id_stadium
            LEFT JOIN participations p ON p.id_stadium = s.id_stadium
        ";
        $where = [];
        $params = [];
        $q = trim((string) ($filters['q'] ?? ''));
        $gov = trim((string) ($filters['gouvernorat'] ?? ''));
        $ville = trim((string) ($filters['ville'] ?? ''));
        if ($q !== '') {
            $where[] = '(s.nom_stadium LIKE :q1 OR s.adresse LIKE :q2 OR s.gouvernorat LIKE :q3 OR s.ville LIKE :q4)';
            $like = '%' . $q . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
            $params[':q4'] = $like;
        }
        if ($gov !== '') {
            $where[] = 's.gouvernorat = :gouvernorat';
            $params[':gouvernorat'] = $gov;
        }
        if ($ville !== '') {
            $where[] = 's.ville = :ville';
            $params[':ville'] = $ville;
        }
        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= "
            GROUP BY
                s.id_stadium, s.nom_stadium, s.adresse, s.gouvernorat, s.ville,
                s.latitude, s.longitude, s.capacite, s.created_at
            ORDER BY s.gouvernorat ASC, s.ville ASC, s.nom_stadium ASC
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function findStadium(int $id): ?array
    {
        $stmt = $this->db->prepare("
            SELECT
                s.*,
                COUNT(DISTINCT m.id_match) AS total_matchs,
                COUNT(DISTINCT p.id_participation) AS total_participations
            FROM stadiums s
            LEFT JOIN matchs m ON m.id_stadium = s.id_stadium
            LEFT JOIN participations p ON p.id_stadium = s.id_stadium
            WHERE s.id_stadium = :id
            GROUP BY s.id_stadium
        ");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function getDistinctVilles(string $gouvernorat = ''): array
    {
        if ($gouvernorat !== '') {
            $stmt = $this->db->prepare("
                SELECT DISTINCT ville FROM stadiums
                WHERE ville IS NOT NULL AND ville <> '' AND gouvernorat = :gov
                ORDER BY ville ASC
            ");
            $stmt->execute([':gov' => $gouvernorat]);
            return $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
        }
        return $this->db->query("
            SELECT DISTINCT ville FROM stadiums
            WHERE ville IS NOT NULL AND ville <> ''
            ORDER BY ville ASC
        ")->fetchAll(PDO::FETCH_COLUMN) ?: [];
    }

    public function getVillesByGouvernoratMap(): array
    {
        $rows = $this->db->query("
            SELECT DISTINCT gouvernorat, ville FROM stadiums
            WHERE gouvernorat IS NOT NULL AND gouvernorat <> ''
              AND ville IS NOT NULL AND ville <> ''
            ORDER BY gouvernorat ASC, ville ASC
        ")->fetchAll();
        $map = [];
        foreach ($rows as $row) {
            $map[(string) $row['gouvernorat']][] = (string) $row['ville'];
        }
        return $map;
    }

    public function createStadium(array $data): int
    {
        $stmt = $this->db->prepare("
            INSERT INTO stadiums (nom_stadium, adresse, gouvernorat, ville, latitude, longitude, capacite)
            VALUES (:nom_stadium, :adresse, :gouvernorat, :ville, :latitude, :longitude, :capacite)
        ");
        $stmt->execute($this->stadiumParams($data));
        return (int) $this->db->lastInsertId();
    }

    public function updateStadium(int $id, array $data): bool
    {
        $stmt = $this->db->prepare("
            UPDATE stadiums
            SET nom_stadium = :nom_stadium, adresse = :adresse, gouvernorat = :gouvernorat,
                ville = :ville, latitude = :latitude, longitude = :longitude, capacite = :capacite
            WHERE id_stadium = :id
        ");
        return $stmt->execute($this->stadiumParams($data) + [':id' => $id]);
    }

    private function stadiumParams(array $data): array
    {
        $lat = str_replace(',', '.', trim((string) ($data['latitude'] ?? '')));
        $lng = str_replace(',', '.', trim((string) ($data['longitude'] ?? '')));
        return [
            ':nom_stadium' => trim((string) ($data['nom_stadium'] ?? '')),
            ':adresse' => trim((string) ($data['adresse'] ?? '')),
            ':gouvernorat' => trim((string) ($data['gouvernorat'] ?? '')) ?: null,
            ':ville' => trim((string) ($data['ville'] ?? '')) ?: null,
            ':latitude' => $lat !== '' ? round((float) $lat, 6) : null,
            ':longitude' => $lng !== '' ? round((float) $lng, 6) : null,
            ':capacite' => (int) ($data['capacite'] ?? 0),
        ];
    }

    public function hasStadiumDependencies(int $id): bool
    {
        $stmt = $this->db->prepare("
            SELECT (SELECT COUNT(*) FROM matchs WHERE id_stadium = :id1)
                 + (SELECT COUNT(*) FROM participations WHERE id_stadium = :id2) AS cnt
        ");
        $stmt->execute([':id1' => $id, ':id2' => $id]);
        return (int) $stmt->fetchColumn() > 0;
    }

    public function deleteStadium(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM stadiums WHERE id_stadium = :id');
        return $stmt->execute([':id' => $id]);
    }

    public function countStadiums(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM stadiums')->fetchColumn();
    }

    public function validateStadiumPayload(array $data): array
    {
        $errors = [];
        $nom = trim((string) ($data['nom_stadium'] ?? ''));
        $gov = trim((string) ($data['gouvernorat'] ?? ''));
        $ville = trim((string) ($data['ville'] ?? ''));
        $adresse = trim((string) ($data['adresse'] ?? ''));
        $capacite = filter_var($data['capacite'] ?? null, FILTER_VALIDATE_INT);

        if ($nom === '' || mb_strlen($nom) > 120) {
            $errors['nom_stadium'] = 'Stadium name is required (max 120 characters).';
        }
        if (!array_key_exists($gov, $this->config['gouvernorats'])) {
            $errors['gouvernorat'] = 'Please select a valid Tunisian governorate.';
        }
        if ($ville === '' || mb_strlen($ville) > 100) {
            $errors['ville'] = 'City is required (max 100 characters).';
        }
        if ($adresse === '' || mb_strlen($adresse) > 255) {
            $errors['adresse'] = 'Address is required (max 255 characters).';
        }
        if ($capacite === false || $capacite < 2 || $capacite > 500) {
            $errors['capacite'] = 'Capacity must be between 2 and 500.';
        }

        $lat = str_replace(',', '.', trim((string) ($data['latitude'] ?? '')));
        $lng = str_replace(',', '.', trim((string) ($data['longitude'] ?? '')));
        if (($lat !== '' && $lng === '') || ($lat === '' && $lng !== '')) {
            $errors['latitude'] = 'Provide both GPS coordinates, or leave both empty.';
        } elseif ($lat !== '' && (!is_numeric($lat) || (float) $lat < 30.0 || (float) $lat > 38.0)) {
            $errors['latitude'] = 'Latitude must be between 30 and 38 (Tunisia).';
        } elseif ($lng !== '' && (!is_numeric($lng) || (float) $lng < 7.0 || (float) $lng > 12.0)) {
            $errors['longitude'] = 'Longitude must be between 7 and 12 (Tunisia).';
        }
        return $errors;
    }

    // --------------------------------------------------------- participations

    public function getParticipations(array $filters = []): array
    {
        $sql = "
            SELECT
                p.*,
                m.sport AS match_sport, m.date_match, m.heure_debut, m.heure_fin,
                m.nombre_joueurs, m.statut AS match_statut,
                s.nom_stadium, s.adresse AS adresse_stadium, s.capacite AS capacite_stadium
            FROM participations p
            INNER JOIN matchs m ON m.id_match = p.id_match
            INNER JOIN stadiums s ON s.id_stadium = p.id_stadium
            WHERE 1 = 1
        ";
        $params = [];
        if (!empty($filters['id_match'])) {
            $sql .= ' AND p.id_match = :id_match ';
            $params[':id_match'] = (int) $filters['id_match'];
        }
        if (!empty($filters['statut'])) {
            $sql .= ' AND p.statut = :statut ';
            $params[':statut'] = $filters['statut'];
        }
        if (!empty($filters['niveau'])) {
            $sql .= ' AND p.niveau = :niveau ';
            $params[':niveau'] = $filters['niveau'];
        }
        if (!empty($filters['email'])) {
            $sql .= ' AND LOWER(p.email) = LOWER(:email) ';
            $params[':email'] = trim((string) $filters['email']);
        }
        if (!empty($filters['id_user'])) {
            $sql .= ' AND p.id_user = :id_user ';
            $params[':id_user'] = (int) $filters['id_user'];
        }
        if (!empty($filters['q'])) {
            $sql .= ' AND (p.nom LIKE :q1 OR p.prenom LIKE :q2 OR p.email LIKE :q3 OR p.telephone LIKE :q4 OR s.nom_stadium LIKE :q5) ';
            $like = '%' . $filters['q'] . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
            $params[':q4'] = $like;
            $params[':q5'] = $like;
        }
        $sql .= ' ORDER BY p.date_inscription DESC ';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function findParticipation(int $id): ?array
    {
        $stmt = $this->db->prepare("
            SELECT p.*, m.date_match, m.heure_debut, m.heure_fin, m.nombre_joueurs,
                   m.statut AS match_statut, s.nom_stadium, s.capacite AS capacite_stadium
            FROM participations p
            INNER JOIN matchs m ON m.id_match = p.id_match
            INNER JOIN stadiums s ON s.id_stadium = p.id_stadium
            WHERE p.id_participation = :id
        ");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function getByMatchId(int $idMatch, ?string $onlyStatut = null): array
    {
        $sql = "
            SELECT p.*, s.nom_stadium
            FROM participations p
            INNER JOIN stadiums s ON s.id_stadium = p.id_stadium
            WHERE p.id_match = :id_match
        ";
        $params = [':id_match' => $idMatch];
        if ($onlyStatut !== null) {
            $sql .= ' AND p.statut = :statut ';
            $params[':statut'] = $onlyStatut;
        }
        $sql .= ' ORDER BY p.date_inscription ASC ';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function existsForMatchAndEmail(int $idMatch, string $email): bool
    {
        $stmt = $this->db->prepare("
            SELECT COUNT(*) FROM participations
            WHERE id_match = :id_match AND LOWER(email) = LOWER(:email)
        ");
        $stmt->execute([':id_match' => $idMatch, ':email' => trim($email)]);
        return (int) $stmt->fetchColumn() > 0;
    }

    public function countAcceptedForMatch(int $idMatch): int
    {
        $stmt = $this->db->prepare("
            SELECT COUNT(*) FROM participations WHERE id_match = :id_match AND statut = 'acceptee'
        ");
        $stmt->execute([':id_match' => $idMatch]);
        return (int) $stmt->fetchColumn();
    }

    public function createParticipation(array $data): int
    {
        $stmt = $this->db->prepare("
            INSERT INTO participations
                (nom, prenom, email, telephone, sport, niveau, statut, id_match, id_stadium, id_user)
            VALUES
                (:nom, :prenom, :email, :telephone, :sport, :niveau, :statut, :id_match, :id_stadium, :id_user)
        ");
        $stmt->execute([
            ':nom' => trim((string) $data['nom']),
            ':prenom' => trim((string) $data['prenom']),
            ':email' => strtolower(trim((string) $data['email'])),
            ':telephone' => trim((string) $data['telephone']),
            ':sport' => (string) $data['sport'],
            ':niveau' => (string) $data['niveau'],
            ':statut' => 'en_attente',
            ':id_match' => (int) $data['id_match'],
            ':id_stadium' => (int) $data['id_stadium'],
            ':id_user' => !empty($data['id_user']) ? (int) $data['id_user'] : null,
        ]);
        $id = (int) $this->db->lastInsertId();
        $this->syncStatuses();
        return $id;
    }

    public function canAcceptParticipation(array $participation): ?string
    {
        $match = $this->findMatch((int) $participation['id_match']);
        if (!$match) {
            return 'Match not found.';
        }
        $accepted = $this->countAcceptedForMatch((int) $match['id_match']);
        $maxPlayers = (int) $match['nombre_joueurs'];
        $stadiumCap = (int) ($match['capacite_stadium'] ?? $maxPlayers);
        if ($accepted >= $maxPlayers || ($stadiumCap > 0 && $accepted >= $stadiumCap)) {
            return 'Cannot accept this player: the match quota or stadium capacity has already been reached.';
        }
        return null;
    }

    public function updateParticipationStatus(int $id, string $statut): bool
    {
        if (!array_key_exists($statut, $this->config['statuts_participation'])) {
            return false;
        }
        $stmt = $this->db->prepare('UPDATE participations SET statut = :statut WHERE id_participation = :id');
        $ok = $stmt->execute([':statut' => $statut, ':id' => $id]);
        $this->syncStatuses();
        return $ok;
    }

    public function deleteParticipation(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM participations WHERE id_participation = :id');
        $ok = $stmt->execute([':id' => $id]);
        $this->syncStatuses();
        return $ok;
    }

    public function validateParticipationPayload(array $post): array
    {
        $errors = [];
        $matchId = (int) ($post['id_match'] ?? 0);
        $nom = trim((string) ($post['nom'] ?? ''));
        $prenom = trim((string) ($post['prenom'] ?? ''));
        $email = trim((string) ($post['email'] ?? ''));
        $tel = trim((string) ($post['telephone'] ?? ''));
        $niveau = trim((string) ($post['niveau'] ?? ''));

        if ($nom === '' || mb_strlen($nom) > 80) {
            $errors['nom'] = 'Last name is required (max 80 characters).';
        }
        if ($prenom === '' || mb_strlen($prenom) > 80) {
            $errors['prenom'] = 'First name is required (max 80 characters).';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
            $errors['email'] = 'Please enter a valid email address.';
        }
        if (!preg_match('/^[0-9+\-\s().]{6,30}$/', $tel)) {
            $errors['telephone'] = 'Invalid phone number.';
        }
        if (!array_key_exists($niveau, $this->config['niveaux'])) {
            $errors['niveau'] = 'Please choose your sport level.';
        }

        $match = $matchId > 0 ? $this->findMatch($matchId) : null;
        if (!$match) {
            $errors['id_match'] = 'Please select an existing match.';
            return $errors;
        }
        if ($this->isPast($match) || $match['statut'] === 'termine') {
            $errors['id_match'] = 'Registration is closed: this match has already finished.';
        } elseif ((int) $match['places_restantes'] <= 0 || $match['statut'] === 'complet') {
            $errors['id_match'] = 'Registration is closed: this match is full.';
        }
        if ($email !== '' && $this->existsForMatchAndEmail($matchId, $email)) {
            $errors['email'] = 'This email address is already registered for this match.';
        }

        $stadiumId = (int) ($match['id_stadium'] ?? 0);
        if ($stadiumId <= 0) {
            $stadiumId = (int) ($post['id_stadium'] ?? 0);
            if ($stadiumId <= 0 || !$this->findStadium($stadiumId)) {
                $errors['id_stadium'] = 'Please select a valid stadium for this match.';
            }
        }
        if ($stadiumId > 0) {
            $stadium = $this->findStadium($stadiumId);
            if ($stadium && (int) $match['inscrits_acceptes'] >= (int) $stadium['capacite']) {
                $errors['id_match'] = 'The stadium capacity has been reached.';
            }
        }
        return $errors;
    }

    // -------------------------------------------------------------- reporting

    public function getStats(): array
    {
        $this->syncStatuses();
        $m = $this->db->query("
            SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN statut = 'a_venir' THEN 1 ELSE 0 END) AS a_venir,
                SUM(CASE WHEN statut = 'complet' THEN 1 ELSE 0 END) AS complets,
                SUM(CASE WHEN statut = 'en_cours' THEN 1 ELSE 0 END) AS en_cours,
                SUM(CASE WHEN statut = 'termine' THEN 1 ELSE 0 END) AS termines
            FROM matchs
        ")->fetch();
        $p = $this->db->query("
            SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN statut = 'en_attente' THEN 1 ELSE 0 END) AS en_attente,
                SUM(CASE WHEN statut = 'acceptee' THEN 1 ELSE 0 END) AS acceptees,
                SUM(CASE WHEN statut = 'refusee' THEN 1 ELSE 0 END) AS refusees
            FROM participations
        ")->fetch();
        return [
            'match' => [
                'total' => (int) ($m['total'] ?? 0),
                'a_venir' => (int) ($m['a_venir'] ?? 0),
                'complets' => (int) ($m['complets'] ?? 0),
                'en_cours' => (int) ($m['en_cours'] ?? 0),
                'termines' => (int) ($m['termines'] ?? 0),
            ],
            'participation' => [
                'total' => (int) ($p['total'] ?? 0),
                'en_attente' => (int) ($p['en_attente'] ?? 0),
                'acceptees' => (int) ($p['acceptees'] ?? 0),
                'refusees' => (int) ($p['refusees'] ?? 0),
            ],
            'stadiums' => $this->countStadiums(),
            'users' => $this->countSharedUsers(),
        ];
    }

    public function countSharedUsers(): int
    {
        try {
            return (int) $this->db->query('SELECT COUNT(*) FROM fixmycity.users')->fetchColumn();
        } catch (Throwable) {
            return 0;
        }
    }

    public function getSharedUsers(): array
    {
        try {
            return $this->db->query('SELECT id, username, email, role FROM fixmycity.users ORDER BY id ASC')->fetchAll();
        } catch (Throwable) {
            return [];
        }
    }

    public function getSharedUserById(int $id): ?array
    {
        try {
            $stmt = $this->db->prepare('SELECT id, username, email, role FROM fixmycity.users WHERE id = :id');
            $stmt->execute([':id' => $id]);
            return $stmt->fetch() ?: null;
        } catch (Throwable) {
            return null;
        }
    }

    public function countSharedAdmins(): int
    {
        try {
            return (int) $this->db->query("SELECT COUNT(*) FROM fixmycity.users WHERE role = 'admin'")->fetchColumn();
        } catch (Throwable) {
            return 0;
        }
    }

    public function setSharedUserRole(int $id, string $role): bool
    {
        if (!in_array($role, ['user', 'admin'], true) || !$this->getSharedUserById($id)) {
            return false;
        }
        try {
            $stmt = $this->db->prepare('UPDATE fixmycity.users SET role = :role WHERE id = :id');
            return $stmt->execute([':role' => $role, ':id' => $id]);
        } catch (Throwable) {
            return false;
        }
    }

    public function deleteSharedUser(int $id): bool
    {
        try {
            $stmt = $this->db->prepare('UPDATE participations SET id_user = NULL WHERE id_user = :id');
            $stmt->execute([':id' => $id]);
            $stmt = $this->db->prepare('DELETE FROM fixmycity.users WHERE id = :id');
            return $stmt->execute([':id' => $id]);
        } catch (Throwable) {
            return false;
        }
    }

    public function getPlayers(): array
    {
        return $this->db->query("
            SELECT
                MIN(p.id_participation) AS id,
                CONCAT(p.prenom, ' ', p.nom) AS player,
                p.email,
                p.telephone,
                p.sport AS preferred_sport,
                p.niveau,
                COUNT(*) AS participations
            FROM participations p
            GROUP BY LOWER(p.email), CONCAT(p.prenom, ' ', p.nom), p.telephone, p.sport, p.niveau
            ORDER BY player ASC
        ")->fetchAll();
    }

    // ---------------------------------------------------------------- helpers

    public function getBalancedTeams(int $idMatch, bool $includePending = false): ?array
    {
        $participants = $includePending
            ? array_values(array_filter(
                $this->getByMatchId($idMatch),
                static fn(array $p): bool => $p['statut'] !== 'refusee'
            ))
            : $this->getByMatchId($idMatch, 'acceptee');
        if (count($participants) < 2) {
            return null;
        }
        return (new TeamBalancer($this->config['niveau_poids']))->balance($participants);
    }

    private function normalizeTime(string $value): string
    {
        $dt = $this->parseTime($value);
        return $dt ? $dt->format('H:i:s') : trim($value);
    }

    private function parseTime(string $value): ?DateTimeImmutable
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }
        return DateTimeImmutable::createFromFormat('H:i:s', $value)
            ?: DateTimeImmutable::createFromFormat('H:i', $value)
            ?: null;
    }
}
