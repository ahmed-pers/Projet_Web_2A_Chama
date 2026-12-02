<?php
/**
 * Modèle Ticket : gère la file d'attente (création, appel, clôture, statistiques).
 */
class Ticket extends Model
{
    protected $table = 'tickets';

    /**
     * Création d'un ticket avec les règles métier simples.
     */
    public function create($data)
    {
        $errors = [];
        $serviceModel = new Service();
        $service = $serviceModel->find($data['service_id']);

        // Règle métier : le service doit exister et être ouvert.
        if (!$service) {
            $errors[] = "Le service choisi n'existe pas.";
        } elseif ((int) $service['is_active'] !== 1) {
            $errors[] = "Ce service est actuellement fermé.";
        }

        // Règle métier : une seule demande active par numéro de téléphone et par jour.
        if ($this->findActiveByPhone($data['phone'])) {
            $errors[] = "Ce numéro possède déjà un ticket en cours aujourd'hui.";
        }

        if ($errors) {
            return ['success' => false, 'errors' => $errors];
        }

        $date = date('Y-m-d');
        $number = $this->nextNumber($service['id'], $date);
        $code = $service['prefix'] . '-' . str_pad($number, 3, '0', STR_PAD_LEFT);

        $userId = !empty($data['user_id']) ? (int) $data['user_id'] : null;

        $stmt = $this->db->prepare(
            "INSERT INTO tickets (user_id, service_id, number, code, client_name, phone, status, ticket_date)
             VALUES (?, ?, ?, ?, ?, ?, 'waiting', ?)"
        );

        $stmt->execute([
            $userId,
            (int) $service['id'],
            $number,
            $code,
            $data['client_name'],
            $data['phone'],
            $date,
        ]);

        return [
            'success' => true,
            'id'      => (int) $this->db->lastInsertId(),
            'code'    => $code,
        ];
    }

    // Numéro suivant du jour pour un service (1, 2, 3, ...).
    public function nextNumber($serviceId, $date)
    {
        $stmt = $this->db->prepare(
            "SELECT COALESCE(MAX(number), 0) + 1
             FROM tickets
             WHERE service_id = ? AND ticket_date = ?"
        );
        $stmt->execute([(int) $serviceId, $date]);

        return (int) $stmt->fetchColumn();
    }

    public function findActiveByPhone($phone)
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM tickets
             WHERE phone = ? AND ticket_date = CURDATE()
               AND status IN ('waiting', 'called')
             LIMIT 1"
        );
        $stmt->execute([$phone]);

        return $stmt->fetch();
    }

    // Ticket avec les informations de son service (jointure).
    public function findDetailed($id)
    {
        $stmt = $this->db->prepare(
            "SELECT t.*, s.name AS service_name, s.avg_minutes
             FROM tickets t
             JOIN services s ON s.id = t.service_id
             WHERE t.id = ?"
        );
        $stmt->execute([(int) $id]);

        return $stmt->fetch();
    }

    // Tickets d'un compte utilisateur (historique complet).
    public function findByUser($userId)
    {
        $stmt = $this->db->prepare(
            "SELECT t.*, s.name AS service_name
             FROM tickets t
             JOIN services s ON s.id = t.service_id
             WHERE t.user_id = ?
             ORDER BY t.ticket_date DESC, t.id DESC"
        );
        $stmt->execute([(int) $userId]);

        return $stmt->fetchAll();
    }

    public function countByUser($userId)
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM tickets WHERE user_id = ?");
        $stmt->execute([(int) $userId]);

        return (int) $stmt->fetchColumn();
    }

    public function findByCode($code)
    {
        $stmt = $this->db->prepare(
            "SELECT t.*, s.name AS service_name, s.avg_minutes
             FROM tickets t
             JOIN services s ON s.id = t.service_id
             WHERE t.code = ? AND t.ticket_date = CURDATE()"
        );
        $stmt->execute([strtoupper(trim($code))]);

        return $stmt->fetch();
    }

    // Tickets du jour avec filtres (back office).
    public function filtered($serviceId = null, $status = null)
    {
        $sql = "SELECT t.*, s.name AS service_name
                FROM tickets t
                JOIN services s ON s.id = t.service_id
                WHERE t.ticket_date = CURDATE()";
        $params = [];

        if ($serviceId) {
            $sql .= " AND t.service_id = ?";
            $params[] = (int) $serviceId;
        }

        if ($status) {
            $sql .= " AND t.status = ?";
            $params[] = $status;
        }

        $sql .= " ORDER BY t.id DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public function countForService($serviceId)
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM tickets WHERE service_id = ?");
        $stmt->execute([(int) $serviceId]);

        return (int) $stmt->fetchColumn();
    }

    public function countWaiting($serviceId)
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM tickets
             WHERE service_id = ? AND status = 'waiting' AND ticket_date = CURDATE()"
        );
        $stmt->execute([(int) $serviceId]);

        return (int) $stmt->fetchColumn();
    }

    // Ticket actuellement appelé pour un service (un seul à la fois).
    public function currentCalled($serviceId)
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM tickets
             WHERE service_id = ? AND status = 'called' AND ticket_date = CURDATE()
             LIMIT 1"
        );
        $stmt->execute([(int) $serviceId]);

        return $stmt->fetch();
    }

    // Position dans la file (1 = prochain à passer).
    public function position($ticket)
    {
        if ($ticket['status'] !== 'waiting') {
            return 0;
        }

        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM tickets
             WHERE service_id = ? AND status = 'waiting'
               AND ticket_date = CURDATE() AND id <= ?"
        );
        $stmt->execute([(int) $ticket['service_id'], (int) $ticket['id']]);

        return (int) $stmt->fetchColumn();
    }

    // Appeler un ticket précis.
    public function call($id)
    {
        $ticket = $this->find($id);

        if (!$ticket) {
            return ['success' => false, 'errors' => ["Ticket introuvable."]];
        }

        if ($ticket['status'] !== 'waiting') {
            return ['success' => false, 'errors' => ["Ce ticket n'est plus en attente."]];
        }

        // Règle métier : un seul ticket appelé à la fois par service.
        $current = $this->currentCalled($ticket['service_id']);
        if ($current) {
            return [
                'success' => false,
                'errors'  => ["Le ticket {$current['code']} est déjà appelé. Terminez-le avant d'appeler le suivant."],
            ];
        }

        $stmt = $this->db->prepare(
            "UPDATE tickets SET status = 'called', called_at = NOW() WHERE id = ?"
        );
        $stmt->execute([(int) $id]);

        return ['success' => true, 'ticket' => $ticket];
    }

    // Appeler le premier ticket en attente d'un service.
    public function callNext($serviceId)
    {
        $current = $this->currentCalled($serviceId);

        if ($current) {
            return [
                'success' => false,
                'errors'  => ["Le ticket {$current['code']} est déjà appelé. Terminez-le avant d'appeler le suivant."],
            ];
        }

        $stmt = $this->db->prepare(
            "SELECT * FROM tickets
             WHERE service_id = ? AND status = 'waiting' AND ticket_date = CURDATE()
             ORDER BY number ASC
             LIMIT 1"
        );
        $stmt->execute([(int) $serviceId]);
        $next = $stmt->fetch();

        if (!$next) {
            return ['success' => false, 'errors' => ["Aucun ticket en attente pour ce service."]];
        }

        return $this->call($next['id']);
    }

    // Marquer un ticket appelé comme servi.
    public function serve($id)
    {
        $ticket = $this->find($id);

        if (!$ticket) {
            return ['success' => false, 'errors' => ["Ticket introuvable."]];
        }

        // Règle métier : seule une personne appelée peut être servie.
        if ($ticket['status'] !== 'called') {
            return ['success' => false, 'errors' => ["Seul un ticket appelé peut être marqué comme servi."]];
        }

        $stmt = $this->db->prepare(
            "UPDATE tickets SET status = 'served', finished_at = NOW() WHERE id = ?"
        );
        $stmt->execute([(int) $id]);

        return ['success' => true, 'ticket' => $ticket];
    }

    // Marquer un ticket comme absent (client qui ne se présente pas).
    public function markAbsent($id)
    {
        $ticket = $this->find($id);

        if (!$ticket) {
            return ['success' => false, 'errors' => ["Ticket introuvable."]];
        }

        if (!in_array($ticket['status'], ['waiting', 'called'], true)) {
            return ['success' => false, 'errors' => ["Ce ticket est déjà terminé."]];
        }

        $stmt = $this->db->prepare(
            "UPDATE tickets SET status = 'absent', finished_at = NOW() WHERE id = ?"
        );
        $stmt->execute([(int) $id]);

        return ['success' => true, 'ticket' => $ticket];
    }

    // Supprimer un ticket terminé (règle métier : jamais un ticket actif).
    public function deleteTicket($id)
    {
        $ticket = $this->find($id);

        if (!$ticket) {
            return ['success' => false, 'errors' => ["Ticket introuvable."]];
        }

        if (in_array($ticket['status'], ['waiting', 'called'], true)) {
            return [
                'success' => false,
                'errors'  => ["Impossible de supprimer un ticket encore actif. Terminez-le d'abord."],
            ];
        }

        $this->delete($id);

        return ['success' => true, 'ticket' => $ticket];
    }

    // Statistiques du jour pour le tableau de bord.
    public function todayStats()
    {
        $stats = ['waiting' => 0, 'called' => 0, 'served' => 0, 'absent' => 0, 'total' => 0];

        $rows = $this->db
            ->query("SELECT status, COUNT(*) AS total FROM tickets WHERE ticket_date = CURDATE() GROUP BY status")
            ->fetchAll();

        foreach ($rows as $row) {
            $status = $row['status'];
            $stats[$status] = (int) $row['total'];
            $stats['total'] += (int) $row['total'];
        }

        return $stats;
    }

    // Durée moyenne réelle de service (en minutes) pour aujourd'hui.
    public function averageServiceMinutesToday()
    {
        $value = $this->db
            ->query(
                "SELECT AVG(TIMESTAMPDIFF(MINUTE, called_at, finished_at))
                 FROM tickets
                 WHERE ticket_date = CURDATE() AND status = 'served'
                   AND called_at IS NOT NULL AND finished_at IS NOT NULL"
            )
            ->fetchColumn();

        return $value === null ? 0 : round((float) $value, 1);
    }
}
