<?php
declare(strict_types=1);

final class MatchModel extends BaseModel
{
    public function syncStatuses(): void
    {
        // 1. Matchs dont la date/heure de fin est passée -> termine
        $this->db->exec("
            UPDATE matchs
            SET statut = 'termine'
            WHERE statut <> 'termine'
              AND TIMESTAMP(date_match, heure_fin) < NOW()
        ");

        // 2. Matchs en cours en ce moment -> en_cours
        $this->db->exec("
            UPDATE matchs
            SET statut = 'en_cours'
            WHERE statut IN ('a_venir', 'complet')
              AND TIMESTAMP(date_match, heure_debut) <= NOW()
              AND TIMESTAMP(date_match, heure_fin) >= NOW()
        ");

        // 3. Matchs à venir dont le quota d'acceptés atteint nombre_joueurs -> complet
        $this->db->exec("
            UPDATE matchs m
            SET m.statut = CASE
                WHEN (
                    SELECT COUNT(*)
                    FROM participations p
                    WHERE p.id_match = m.id_match
                      AND p.statut = 'acceptee'
                ) >= m.nombre_joueurs THEN 'complet'
                ELSE 'a_venir'
            END
            WHERE m.statut IN ('a_venir', 'complet')
              AND TIMESTAMP(m.date_match, m.heure_debut) > NOW()
        ");
    }

    public function getAll(array $filters = [], bool $onlyUpcoming = false): array
    {
        $this->syncStatuses();

        $sql = "
            SELECT
                m.id_match,
                m.id_stadium,
                m.sport,
                m.date_match,
                m.heure_debut,
                m.heure_fin,
                m.nombre_joueurs,
                m.statut,
                s.nom_stadium,
                s.adresse AS adresse_stadium,
                s.capacite AS capacite_stadium,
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
            $params[':id_stadium'] = (int)$filters['id_stadium'];
        }

        if (!empty($filters['date_match'])) {
            $sql .= " AND m.date_match = :date_match ";
            $params[':date_match'] = $filters['date_match'];
        }

        if (!empty($filters['q'])) {
            $sql .= " AND (m.sport LIKE :q1 OR s.nom_stadium LIKE :q2 OR s.adresse LIKE :q3) ";
            $like = '%' . $filters['q'] . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
        }

        $sql .= "
            GROUP BY
                m.id_match, m.id_stadium, m.sport, m.date_match,
                m.heure_debut, m.heure_fin, m.nombre_joueurs, m.statut,
                s.nom_stadium, s.adresse, s.capacite
            ORDER BY m.date_match ASC, m.heure_debut ASC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $this->syncStatuses();

        $stmt = $this->db->prepare("
            SELECT
                m.*,
                s.nom_stadium,
                s.adresse AS adresse_stadium,
                s.capacite AS capacite_stadium,
                COUNT(CASE WHEN p.statut = 'acceptee' THEN 1 END) AS inscrits_acceptes,
                COUNT(CASE WHEN p.statut = 'en_attente' THEN 1 END) AS inscrits_attente,
                GREATEST(0, m.nombre_joueurs - COUNT(CASE WHEN p.statut = 'acceptee' THEN 1 END)) AS places_restantes
            FROM matchs m
            LEFT JOIN stadiums s ON s.id_stadium = m.id_stadium
            LEFT JOIN participations p ON p.id_match = m.id_match
            WHERE m.id_match = :id
            GROUP BY m.id_match
        ");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare("
            INSERT INTO matchs (id_stadium, sport, date_match, heure_debut, heure_fin, nombre_joueurs, statut)
            VALUES (:id_stadium, :sport, :date_match, :heure_debut, :heure_fin, :nombre_joueurs, 'a_venir')
        ");
        $stmt->execute([
            ':id_stadium' => !empty($data['id_stadium']) ? (int)$data['id_stadium'] : null,
            ':sport' => $data['sport'],
            ':date_match' => $data['date_match'],
            ':heure_debut' => $data['heure_debut'],
            ':heure_fin' => $data['heure_fin'],
            ':nombre_joueurs' => (int)$data['nombre_joueurs'],
        ]);
        $id = (int)$this->db->lastInsertId();
        $this->syncStatuses();
        return $id;
    }

    public function update(int $id, array $data): bool
    {
        $stmt = $this->db->prepare("
            UPDATE matchs
            SET id_stadium = :id_stadium,
                sport = :sport,
                date_match = :date_match,
                heure_debut = :heure_debut,
                heure_fin = :heure_fin,
                nombre_joueurs = :nombre_joueurs
            WHERE id_match = :id
        ");
        $ok = $stmt->execute([
            ':id_stadium' => !empty($data['id_stadium']) ? (int)$data['id_stadium'] : null,
            ':sport' => $data['sport'],
            ':date_match' => $data['date_match'],
            ':heure_debut' => $data['heure_debut'],
            ':heure_fin' => $data['heure_fin'],
            ':nombre_joueurs' => (int)$data['nombre_joueurs'],
            ':id' => $id,
        ]);
        $this->syncStatuses();
        return $ok;
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM matchs WHERE id_match = :id");
        return $stmt->execute([':id' => $id]);
    }

    public function isPast(array $match): bool
    {
        $endStr = ($match['date_match'] ?? '') . ' ' . ($match['heure_fin'] ?? '00:00:00');
        try {
            $endDt = new DateTimeImmutable($endStr);
            return $endDt < new DateTimeImmutable('now');
        } catch (Throwable) {
            return true;
        }
    }

    public function getStats(): array
    {
        $this->syncStatuses();
        $row = $this->db->query("
            SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN statut = 'a_venir' THEN 1 ELSE 0 END) AS a_venir,
                SUM(CASE WHEN statut = 'complet' THEN 1 ELSE 0 END) AS complets,
                SUM(CASE WHEN statut = 'termine' THEN 1 ELSE 0 END) AS termines
            FROM matchs
        ")->fetch();

        return [
            'total' => (int)($row['total'] ?? 0),
            'a_venir' => (int)($row['a_venir'] ?? 0),
            'complets' => (int)($row['complets'] ?? 0),
            'termines' => (int)($row['termines'] ?? 0),
        ];
    }
}
