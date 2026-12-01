<?php

/**
 * Model for the "veterinaire" table.
 * Kept simple: we mainly need it to fill the <select> in the appointment form.
 */
class VeterinaireModel
{
    private PDO $pdo;

    public const SPECIALITES = [
        'Small animals', 'Surgery', 'Exotic pets', 'Dermatology',
        'Cardiology', 'Dentistry', 'Large animals',
    ];

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function all(): array
    {
        $stmt = $this->pdo->query(
            'SELECT v.*, vl.nom_ville
             FROM veterinaire v
             JOIN ville vl ON vl.id_ville = v.id_ville
             ORDER BY v.nom'
        );
        return $stmt->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM veterinaire WHERE id_veterinaire = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public function create(array $d): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO veterinaire (nom, specialite, telephone, email, id_ville)
             VALUES (:nom, :specialite, :telephone, :email, :id_ville)'
        );
        $stmt->execute($d);
        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id, array $d): void
    {
        $d['id'] = $id;
        $stmt = $this->pdo->prepare(
            'UPDATE veterinaire SET nom = :nom, specialite = :specialite, telephone = :telephone,
                                    email = :email, id_ville = :id_ville
             WHERE id_veterinaire = :id'
        );
        $stmt->execute($d);
    }

    public function delete(int $id): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM veterinaire WHERE id_veterinaire = :id');
        $stmt->execute(['id' => $id]);
    }

    /** all the cities, used for the <select> when adding a veterinarian */
    public function villes(): array
    {
        return $this->pdo->query('SELECT * FROM ville ORDER BY nom_ville')->fetchAll();
    }

    public function count(): int
    {
        return (int) $this->pdo->query('SELECT COUNT(*) FROM veterinaire')->fetchColumn();
    }
}
