<?php

require_once __DIR__ . '/../helpers/Uploader.php';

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
            'INSERT INTO veterinaire (nom, specialite, telephone, email, photo, id_ville)
             VALUES (:nom, :specialite, :telephone, :email, :photo, :id_ville)'
        );
        $stmt->execute([
            'nom' => $d['nom'],
            'specialite' => $d['specialite'],
            'telephone' => $d['telephone'],
            'email' => $d['email'],
            'photo' => $d['photo'] ?? null,
            'id_ville' => $d['id_ville'],
        ]);
        return (int) $this->pdo->lastInsertId();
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

    public function villes(): array
    {
        return $this->pdo->query('SELECT * FROM ville ORDER BY nom_ville')->fetchAll();
    }

    public function count(): int
    {
        return (int) $this->pdo->query('SELECT COUNT(*) FROM veterinaire')->fetchColumn();
    }
}
