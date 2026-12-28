<?php
declare(strict_types=1);

final class Participation extends BaseModel
{
    public function getAll(array $filters = []): array
    {
        $sql = "
            SELECT
                p.*,
                m.sport AS match_sport,
                m.date_match,
                m.heure_debut,
                m.heure_fin,
                m.nombre_joueurs,
                m.statut AS match_statut,
                s.nom_stadium,
                s.adresse AS adresse_stadium,
                s.capacite AS capacite_stadium
            FROM participations p
            INNER JOIN matchs m ON m.id_match = p.id_match
            INNER JOIN stadiums s ON s.id_stadium = p.id_stadium
            WHERE 1 = 1
        ";

        $params = [];

        if (!empty($filters['id_match'])) {
            $sql .= " AND p.id_match = :id_match ";
            $params[':id_match'] = (int)$filters['id_match'];
        }

        if (!empty($filters['statut'])) {
            $sql .= " AND p.statut = :statut ";
            $params[':statut'] = $filters['statut'];
        }

        if (!empty($filters['niveau'])) {
            $sql .= " AND p.niveau = :niveau ";
            $params[':niveau'] = $filters['niveau'];
        }

        if (!empty($filters['email'])) {
            $sql .= " AND LOWER(p.email) = LOWER(:email) ";
            $params[':email'] = trim($filters['email']);
        }

        if (!empty($filters['q'])) {
            $sql .= " AND (p.nom LIKE :q1 OR p.prenom LIKE :q2 OR p.email LIKE :q3 OR p.telephone LIKE :q4 OR s.nom_stadium LIKE :q5) ";
            $like = '%' . $filters['q'] . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
            $params[':q4'] = $like;
            $params[':q5'] = $like;
        }

        $sql .= " ORDER BY p.date_inscription DESC ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare("
            SELECT
                p.*,
                m.date_match,
                m.heure_debut,
                m.heure_fin,
                m.nombre_joueurs,
                m.statut AS match_statut,
                s.nom_stadium,
                s.adresse AS adresse_stadium,
                s.capacite AS capacite_stadium
            FROM participations p
            INNER JOIN matchs m ON m.id_match = p.id_match
            INNER JOIN stadiums s ON s.id_stadium = p.id_stadium
            WHERE p.id_participation = :id
        ");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function getByMatchId(int $idMatch, ?string $onlyStatut = null): array
    {
        $sql = "
            SELECT
                p.*,
                s.nom_stadium
            FROM participations p
            INNER JOIN stadiums s ON s.id_stadium = p.id_stadium
            WHERE p.id_match = :id_match
        ";
        $params = [':id_match' => $idMatch];

        if ($onlyStatut !== null) {
            $sql .= " AND p.statut = :statut ";
            $params[':statut'] = $onlyStatut;
        }

        $sql .= " ORDER BY p.date_inscription ASC ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function existsForMatchAndEmail(int $idMatch, string $email): bool
    {
        $stmt = $this->db->prepare("
            SELECT COUNT(*)
            FROM participations
            WHERE id_match = :id_match
              AND LOWER(email) = LOWER(:email)
        ");
        $stmt->execute([
            ':id_match' => $idMatch,
            ':email' => trim($email),
        ]);
        return (int)$stmt->fetchColumn() > 0;
    }

    public function countAcceptedForMatch(int $idMatch): int
    {
        $stmt = $this->db->prepare("
            SELECT COUNT(*)
            FROM participations
            WHERE id_match = :id_match
              AND statut = 'acceptee'
        ");
        $stmt->execute([':id_match' => $idMatch]);
        return (int)$stmt->fetchColumn();
    }

    public function create(array $data): int
    {
        // Note intégration finale USER :
        // Lorsque la colonne id_user sera ajoutée à participations, passer $data['id_user'] ?? null ici.
        $stmt = $this->db->prepare("
            INSERT INTO participations (nom, prenom, email, telephone, sport, niveau, statut, id_match, id_stadium)
            VALUES (:nom, :prenom, :email, :telephone, :sport, :niveau, :statut, :id_match, :id_stadium)
        ");
        $stmt->execute([
            ':nom' => $data['nom'],
            ':prenom' => $data['prenom'],
            ':email' => strtolower(trim($data['email'])),
            ':telephone' => $data['telephone'],
            ':sport' => $data['sport'],
            ':niveau' => $data['niveau'],
            ':statut' => $data['statut'] ?? 'en_attente',
            ':id_match' => (int)$data['id_match'],
            ':id_stadium' => (int)$data['id_stadium'],
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function updateStatus(int $id, string $statut): bool
    {
        $stmt = $this->db->prepare("
            UPDATE participations
            SET statut = :statut
            WHERE id_participation = :id
        ");
        return $stmt->execute([
            ':statut' => $statut,
            ':id' => $id,
        ]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM participations WHERE id_participation = :id");
        return $stmt->execute([':id' => $id]);
    }

    public function getStats(): array
    {
        $row = $this->db->query("
            SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN statut = 'en_attente' THEN 1 ELSE 0 END) AS en_attente,
                SUM(CASE WHEN statut = 'acceptee' THEN 1 ELSE 0 END) AS acceptees,
                SUM(CASE WHEN statut = 'refusee' THEN 1 ELSE 0 END) AS refusees
            FROM participations
        ")->fetch();

        return [
            'total' => (int)($row['total'] ?? 0),
            'en_attente' => (int)($row['en_attente'] ?? 0),
            'acceptees' => (int)($row['acceptees'] ?? 0),
            'refusees' => (int)($row['refusees'] ?? 0),
        ];
    }
}
