<?php
/**
 * Modèle Service : gère les services proposés dans la file d'attente.
 */
class Service extends Model
{
    protected $table = 'services';

    // Services ouverts au public (utilisés par le front office).
    public function activeServices()
    {
        return $this->db
            ->query("SELECT * FROM services WHERE is_active = 1 ORDER BY name ASC")
            ->fetchAll();
    }

    public function findByName($name, $ignoreId = null)
    {
        $sql = "SELECT * FROM services WHERE name = ?";
        $params = [$name];

        if ($ignoreId) {
            $sql .= " AND id <> ?";
            $params[] = (int) $ignoreId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch();
    }

    public function findByPrefix($prefix, $ignoreId = null)
    {
        $sql = "SELECT * FROM services WHERE prefix = ?";
        $params = [$prefix];

        if ($ignoreId) {
            $sql .= " AND id <> ?";
            $params[] = (int) $ignoreId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch();
    }

    public function create($data)
    {
        $errors = [];

        // Règle métier : le nom et le préfixe doivent être uniques.
        if ($this->findByName($data['name'])) {
            $errors[] = t('error.serviceExists');
        }
        if ($this->findByPrefix($data['prefix'])) {
            $errors[] = t('error.prefixUsed');
        }

        if ($errors) {
            return ['success' => false, 'errors' => $errors];
        }

        $stmt = $this->db->prepare(
            "INSERT INTO services (name, prefix, description, avg_minutes, is_active)
             VALUES (?, ?, ?, ?, ?)"
        );

        $stmt->execute([
            $data['name'],
            strtoupper($data['prefix']),
            $data['description'],
            (int) $data['avg_minutes'],
            (int) $data['is_active'],
        ]);

        return ['success' => true, 'id' => (int) $this->db->lastInsertId()];
    }

    public function update($id, $data)
    {
        if (!$this->find($id)) {
            return ['success' => false, 'errors' => [t('error.serviceNotFound')]];
        }

        $errors = [];

        if ($this->findByName($data['name'], $id)) {
            $errors[] = t('error.serviceExists');
        }
        if ($this->findByPrefix($data['prefix'], $id)) {
            $errors[] = t('error.prefixUsed');
        }

        if ($errors) {
            return ['success' => false, 'errors' => $errors];
        }

        $stmt = $this->db->prepare(
            "UPDATE services
             SET name = ?, prefix = ?, description = ?, avg_minutes = ?, is_active = ?
             WHERE id = ?"
        );

        $stmt->execute([
            $data['name'],
            strtoupper($data['prefix']),
            $data['description'],
            (int) $data['avg_minutes'],
            (int) $data['is_active'],
            (int) $id,
        ]);

        return ['success' => true];
    }

    public function deleteService($id)
    {
        $service = $this->find($id);

        if (!$service) {
            return ['success' => false, 'errors' => [t('error.serviceNotFound')]];
        }

        // Règle métier : on ne supprime pas un service qui possède des tickets.
        $tickets = new Ticket();
        if ($tickets->countForService($id) > 0) {
            return [
                'success' => false,
                'errors'  => [t('error.serviceHasTickets')],
            ];
        }

        $this->delete($id);
        return ['success' => true];
    }
}
