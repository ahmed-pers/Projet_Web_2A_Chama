<?php

/**
 * Model for the "ticket_support" table: the real support messages sent
 * from frontoffice/support.php and answered from backoffice/messages.php.
 */
class SupportModel
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /** newest messages first */
    public function all(): array
    {
        $stmt = $this->pdo->query('SELECT * FROM ticket_support ORDER BY id_ticket DESC');
        return $stmt->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM ticket_support WHERE id_ticket = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public function create(array $d): int
    {
        $sql = 'INSERT INTO ticket_support (nom, contact_method, email, telephone, sujet, message)
                VALUES (:nom, :contact_method, :email, :telephone, :sujet, :message)
                RETURNING id_ticket INTO :new_id';
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue('nom', $d['nom']);
        $stmt->bindValue('contact_method', $d['contact_method']);
        $stmt->bindValue('email', $d['email']);
        $stmt->bindValue('telephone', $d['telephone']);
        $stmt->bindValue('sujet', $d['sujet']);
        $stmt->bindValue('message', $d['message']);
        $stmt->bindParam('new_id', $newId, PDO::PARAM_INT, 10);
        $stmt->execute();
        return (int) $newId;
    }

    /** saves the admin's reply and marks the ticket closed */
    public function reply(int $id, string $reponse): void
    {
        $stmt = $this->pdo->prepare(
            "UPDATE ticket_support
             SET reponse = :reponse, date_reponse = SYSDATE, statut = 'closed'
             WHERE id_ticket = :id"
        );
        $stmt->execute(['reponse' => $reponse, 'id' => $id]);
    }

    public function countOpen(): int
    {
        return (int) $this->pdo->query("SELECT COUNT(*) FROM ticket_support WHERE statut = 'open'")->fetchColumn();
    }
}
