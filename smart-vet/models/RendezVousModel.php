<?php

/**
 * Model for the "rendez_vous" table.
 * This is the entity that is LINKED to the two others with a JOIN:
 * one appointment points to one animal (id_animal) and one veterinarian (id_veterinaire).
 */
class RendezVousModel
{
    private PDO $pdo;

    public const STATUTS = ['pending', 'confirmed', 'done', 'cancelled'];

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * The JOIN asked by the teacher: this single query reads from 3 tables
     * (rendez_vous + animal + veterinaire) to show one readable line per appointment.
     */
    public function allWithDetails(): array
    {
        $sql = 'SELECT r.*,
                       a.nom  AS animal_nom,
                       a.type AS animal_type,
                       a.nom_proprietaire,
                       v.nom  AS veterinaire_nom
                FROM rendez_vous r
                JOIN animal      a ON a.id_animal      = r.id_animal
                JOIN veterinaire v ON v.id_veterinaire = r.id_veterinaire
                ORDER BY r.date_rdv, r.heure';
        return $this->pdo->query($sql)->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM rendez_vous WHERE id_rdv = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /**
     * Business rule (advanced): a veterinarian cannot have two appointments
     * at the exact same date and time. Returns true if that slot is already taken.
     * $excludeId is used when editing, so the appointment does not conflict with itself.
     */
    public function hasConflict(int $id_veterinaire, string $date_rdv, string $heure, ?int $excludeId = null): bool
    {
        // NOTE: Oracle uses single quotes for text ('cancelled'), double quotes
        // are reserved for column/table names there, so this must stay single-quoted.
        $sql = "SELECT COUNT(*) FROM rendez_vous
                WHERE id_veterinaire = :vet AND date_rdv = :date AND heure = :heure
                  AND statut != 'cancelled'";
        $params = ['vet' => $id_veterinaire, 'date' => $date_rdv, 'heure' => $heure];
        if ($excludeId !== null) {
            $sql .= ' AND id_rdv != :exclude';
            $params['exclude'] = $excludeId;
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Business rule (advanced, value added for a vet clinic): the same animal
     * should not be booked twice on the same day, it's almost always a mistake.
     */
    public function animalAlreadyBookedThatDay(int $id_animal, string $date_rdv, ?int $excludeId = null): bool
    {
        $sql = "SELECT COUNT(*) FROM rendez_vous
                WHERE id_animal = :animal AND date_rdv = :date AND statut != 'cancelled'";
        $params = ['animal' => $id_animal, 'date' => $date_rdv];
        if ($excludeId !== null) {
            $sql .= ' AND id_rdv != :exclude';
            $params['exclude'] = $excludeId;
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn() > 0;
    }

    public function create(array $d): int
    {
        // Oracle note: there is no lastInsertId() like in MySQL, so we ask Oracle
        // to hand the new id straight back with "RETURNING ... INTO :new_id".
        $sql = 'INSERT INTO rendez_vous (date_rdv, heure, motif, statut, id_animal, id_veterinaire)
                VALUES (:date_rdv, :heure, :motif, :statut, :id_animal, :id_veterinaire)
                RETURNING id_rdv INTO :new_id';
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue('date_rdv', $d['date_rdv']);
        $stmt->bindValue('heure', $d['heure']);
        $stmt->bindValue('motif', $d['motif']);
        $stmt->bindValue('statut', $d['statut'] ?? 'pending');
        $stmt->bindValue('id_animal', $d['id_animal']);
        $stmt->bindValue('id_veterinaire', $d['id_veterinaire']);
        $stmt->bindParam('new_id', $newId, PDO::PARAM_INT, 10);
        $stmt->execute();
        return (int) $newId;
    }

    public function update(int $id, array $d): void
    {
        $sql = 'UPDATE rendez_vous SET
                    date_rdv = :date_rdv, heure = :heure, motif = :motif,
                    statut = :statut, id_animal = :id_animal, id_veterinaire = :id_veterinaire
                WHERE id_rdv = :id';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'date_rdv' => $d['date_rdv'],
            'heure' => $d['heure'],
            'motif' => $d['motif'],
            'statut' => $d['statut'],
            'id_animal' => $d['id_animal'],
            'id_veterinaire' => $d['id_veterinaire'],
            'id' => $id,
        ]);
    }

    public function delete(int $id): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM rendez_vous WHERE id_rdv = :id');
        $stmt->execute(['id' => $id]);
    }

    public function countToday(): int
    {
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM rendez_vous WHERE date_rdv = :t AND statut != 'cancelled'");
        $stmt->execute(['t' => date('Y-m-d')]);
        return (int) $stmt->fetchColumn();
    }

    public function countPending(): int
    {
        return (int) $this->pdo->query("SELECT COUNT(*) FROM rendez_vous WHERE statut = 'pending'")->fetchColumn();
    }
}
