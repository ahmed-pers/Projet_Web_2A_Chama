<?php

require_once __DIR__ . '/../helpers/Uploader.php';

/**
 * Model = the only class allowed to talk to the "animal" table.
 * It never prints HTML, it only gives/receives arrays.
 */
class AnimalModel
{
    private PDO $pdo;

    /** the list of values allowed in the "type" column (same as the HTML <select>) */
    public const TYPES = ['Dog', 'Cat', 'Bird', 'Rabbit', 'Reptile', 'Other'];

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /** all the animals, newest first */
    public function all(): array
    {
        $stmt = $this->pdo->query('SELECT * FROM animal ORDER BY id_animal DESC');
        return $stmt->fetchAll();
    }

    /** one animal, or null if the id does not exist */
    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM animal WHERE id_animal = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /** INSERT a new animal, returns the new id */
    public function create(array $d): int
    {
        // Oracle note: there is no lastInsertId() like in MySQL, so we ask Oracle
        // to hand the new id straight back with "RETURNING ... INTO :new_id".
        $sql = 'INSERT INTO animal
                    (nom, type, race, age, notes, photo, nom_proprietaire, email_proprietaire, telephone_proprietaire)
                VALUES
                    (:nom, :type, :race, :age, :notes, :photo, :nom_proprietaire, :email_proprietaire, :telephone_proprietaire)
                RETURNING id_animal INTO :new_id';
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue('nom', $d['nom']);
        $stmt->bindValue('type', $d['type']);
        $stmt->bindValue('race', $d['race']);
        $stmt->bindValue('age', $d['age']);
        $stmt->bindValue('notes', $d['notes']);
        $stmt->bindValue('photo', $d['photo']);
        $stmt->bindValue('nom_proprietaire', $d['nom_proprietaire']);
        $stmt->bindValue('email_proprietaire', $d['email_proprietaire']);
        $stmt->bindValue('telephone_proprietaire', $d['telephone_proprietaire']);
        $stmt->bindParam('new_id', $newId, PDO::PARAM_INT, 10);
        $stmt->execute();
        return (int) $newId;
    }

    /** UPDATE an existing animal */
    public function update(int $id, array $d): void
    {
        $sql = 'UPDATE animal SET
                    nom = :nom, type = :type, race = :race, age = :age, notes = :notes, photo = :photo,
                    nom_proprietaire = :nom_proprietaire,
                    email_proprietaire = :email_proprietaire,
                    telephone_proprietaire = :telephone_proprietaire
                WHERE id_animal = :id';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'nom' => $d['nom'],
            'type' => $d['type'],
            'race' => $d['race'],
            'age' => $d['age'],
            'notes' => $d['notes'],
            'photo' => $d['photo'],
            'nom_proprietaire' => $d['nom_proprietaire'],
            'email_proprietaire' => $d['email_proprietaire'],
            'telephone_proprietaire' => $d['telephone_proprietaire'],
            'id' => $id,
        ]);
    }

    /** DELETE an animal (its appointments are deleted too, see smart_vet.sql "ON DELETE CASCADE") */
    public function delete(int $id): void
    {
        $existing = $this->find($id);
        $stmt = $this->pdo->prepare('DELETE FROM animal WHERE id_animal = :id');
        $stmt->execute(['id' => $id]);
        if ($existing !== null) {
            Uploader::delete($existing['photo'] ?? null);
        }
    }

    public function count(): int
    {
        return (int) $this->pdo->query('SELECT COUNT(*) FROM animal')->fetchColumn();
    }
}
