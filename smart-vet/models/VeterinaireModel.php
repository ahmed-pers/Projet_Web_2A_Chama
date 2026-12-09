<?php

require_once __DIR__ . '/../helpers/Uploader.php';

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
        // Oracle note: there is no lastInsertId() like in MySQL, so we ask Oracle
        // to hand the new id straight back with "RETURNING ... INTO :new_id".
        $stmt = $this->pdo->prepare(
            'INSERT INTO veterinaire (nom, specialite, telephone, email, photo, id_ville)
             VALUES (:nom, :specialite, :telephone, :email, :photo, :id_ville)
             RETURNING id_veterinaire INTO :new_id'
        );
        $stmt->bindValue('nom', $d['nom']);
        $stmt->bindValue('specialite', $d['specialite']);
        $stmt->bindValue('telephone', $d['telephone']);
        $stmt->bindValue('email', $d['email']);
        $stmt->bindValue('photo', $d['photo']);
        $stmt->bindValue('id_ville', $d['id_ville']);
        $stmt->bindParam('new_id', $newId, PDO::PARAM_INT, 10);
        $stmt->execute();
        return (int) $newId;
    }

    public function update(int $id, array $d): void
    {
        $d['id'] = $id;
        $stmt = $this->pdo->prepare(
            'UPDATE veterinaire SET nom = :nom, specialite = :specialite, telephone = :telephone,
                                    email = :email, photo = :photo, id_ville = :id_ville
             WHERE id_veterinaire = :id'
        );
        $stmt->execute($d);
    }

    public function delete(int $id): void
    {
        $existing = $this->find($id);
        $stmt = $this->pdo->prepare('DELETE FROM veterinaire WHERE id_veterinaire = :id');
        $stmt->execute(['id' => $id]);
        if ($existing !== null) {
            Uploader::delete($existing['photo'] ?? null);
        }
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
