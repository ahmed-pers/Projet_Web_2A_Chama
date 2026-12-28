<?php
declare(strict_types=1);

final class Stadium extends BaseModel
{
    public function getAll(string|array $filters = ''): array
    {
        if (is_string($filters)) {
            $filters = ['q' => $filters];
        }

        $search = trim((string)($filters['q'] ?? ''));
        $gouvernorat = trim((string)($filters['gouvernorat'] ?? ''));
        $ville = trim((string)($filters['ville'] ?? ''));

        $sql = "
            SELECT
                s.id_stadium,
                s.nom_stadium,
                s.adresse,
                s.gouvernorat,
                s.ville,
                s.latitude,
                s.longitude,
                s.capacite,
                s.created_at,
                COUNT(DISTINCT m.id_match) AS total_matchs,
                COUNT(DISTINCT CASE WHEN p.statut = 'acceptee' THEN p.id_participation END) AS total_participants_acceptes
            FROM stadiums s
            LEFT JOIN matchs m ON m.id_stadium = s.id_stadium
            LEFT JOIN participations p ON p.id_stadium = s.id_stadium
        ";

        $where = [];
        $params = [];

        if ($search !== '') {
            $where[] = "(s.nom_stadium LIKE :q1 OR s.adresse LIKE :q2 OR s.gouvernorat LIKE :q3 OR s.ville LIKE :q4)";
            $like = '%' . $search . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
            $params[':q4'] = $like;
        }

        if ($gouvernorat !== '') {
            $where[] = "s.gouvernorat = :gouvernorat";
            $params[':gouvernorat'] = $gouvernorat;
        }

        if ($ville !== '') {
            $where[] = "s.ville = :ville";
            $params[':ville'] = $ville;
        }

        if ($where !== []) {
            $sql .= " WHERE " . implode(' AND ', $where);
        }

        $sql .= "
            GROUP BY
                s.id_stadium,
                s.nom_stadium,
                s.adresse,
                s.gouvernorat,
                s.ville,
                s.latitude,
                s.longitude,
                s.capacite,
                s.created_at
            ORDER BY s.gouvernorat ASC, s.ville ASC, s.nom_stadium ASC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getDistinctVilles(string $gouvernorat = ''): array
    {
        if ($gouvernorat !== '') {
            $stmt = $this->db->prepare("
                SELECT DISTINCT ville
                FROM stadiums
                WHERE ville IS NOT NULL AND ville <> '' AND gouvernorat = :gov
                ORDER BY ville ASC
            ");
            $stmt->execute([':gov' => $gouvernorat]);
            return $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
        }

        $stmt = $this->db->query("
            SELECT DISTINCT ville
            FROM stadiums
            WHERE ville IS NOT NULL AND ville <> ''
            ORDER BY ville ASC
        ");
        return $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
    }

    public function getVillesByGouvernoratMap(): array
    {
        $stmt = $this->db->query("
            SELECT DISTINCT gouvernorat, ville
            FROM stadiums
            WHERE gouvernorat IS NOT NULL AND gouvernorat <> ''
              AND ville IS NOT NULL AND ville <> ''
            ORDER BY gouvernorat ASC, ville ASC
        ");
        $map = [];
        foreach ($stmt->fetchAll() as $row) {
            $gov = (string)$row['gouvernorat'];
            $ville = (string)$row['ville'];
            $map[$gov][] = $ville;
        }
        return $map;
    }

    public function findById(int $id): ?array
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
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare("
            INSERT INTO stadiums (nom_stadium, adresse, gouvernorat, ville, latitude, longitude, capacite)
            VALUES (:nom_stadium, :adresse, :gouvernorat, :ville, :latitude, :longitude, :capacite)
        ");
        $stmt->execute([
            ':nom_stadium' => $data['nom_stadium'],
            ':adresse' => $data['adresse'],
            ':gouvernorat' => $data['gouvernorat'] !== '' ? $data['gouvernorat'] : null,
            ':ville' => $data['ville'] !== '' ? $data['ville'] : null,
            ':latitude' => $data['latitude'],
            ':longitude' => $data['longitude'],
            ':capacite' => (int)$data['capacite'],
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $stmt = $this->db->prepare("
            UPDATE stadiums
            SET nom_stadium = :nom_stadium,
                adresse = :adresse,
                gouvernorat = :gouvernorat,
                ville = :ville,
                latitude = :latitude,
                longitude = :longitude,
                capacite = :capacite
            WHERE id_stadium = :id
        ");
        return $stmt->execute([
            ':nom_stadium' => $data['nom_stadium'],
            ':adresse' => $data['adresse'],
            ':gouvernorat' => $data['gouvernorat'] !== '' ? $data['gouvernorat'] : null,
            ':ville' => $data['ville'] !== '' ? $data['ville'] : null,
            ':latitude' => $data['latitude'],
            ':longitude' => $data['longitude'],
            ':capacite' => (int)$data['capacite'],
            ':id' => $id,
        ]);
    }

    public function hasDependencies(int $id): bool
    {
        $stmt = $this->db->prepare("
            SELECT
                (SELECT COUNT(*) FROM matchs WHERE id_stadium = :id1) +
                (SELECT COUNT(*) FROM participations WHERE id_stadium = :id2) AS cnt
        ");
        $stmt->execute([':id1' => $id, ':id2' => $id]);
        return (int)$stmt->fetchColumn() > 0;
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM stadiums WHERE id_stadium = :id");
        return $stmt->execute([':id' => $id]);
    }

    public function countAll(): int
    {
        return (int)$this->db->query("SELECT COUNT(*) FROM stadiums")->fetchColumn();
    }
}
