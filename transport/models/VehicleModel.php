<?php
declare(strict_types=1);

class VehicleModel
{
    private PDO $db;

    public function __construct(PDO $db) { $this->db = $db; }

    public function all(bool $availableOnly = false): array
    {
        $sql = 'SELECT * FROM rental_vehicle' . ($availableOnly ? " WHERE status = 'available'" : '') . ' ORDER BY id DESC';
        return $this->db->query($sql)->fetchAll();
    }

    public function shops(): array
    {
        return $this->db->query('SELECT * FROM transport_shop ORDER BY id ASC')->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM rental_vehicle WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function hasActiveRental(int $vehicleId): bool
    {
        $stmt = $this->db->prepare("SELECT 1 FROM vehicle_rental WHERE vehicle_id = ? AND status IN ('pending_payment','active') LIMIT 1");
        $stmt->execute([$vehicleId]);
        return (bool) $stmt->fetchColumn();
    }

    public function create(array $vehicle): void
    {
        $stmt = $this->db->prepare('INSERT INTO rental_vehicle (name,type,location,details,price_per_day,status,latitude,longitude) VALUES (:name,:type,:location,:details,:price,:status,:latitude,:longitude)');
        $this->save($stmt, $vehicle);
    }

    public function update(int $id, array $vehicle): void
    {
        $stmt = $this->db->prepare('UPDATE rental_vehicle SET name=:name,type=:type,location=:location,details=:details,price_per_day=:price,status=:status,latitude=:latitude,longitude=:longitude WHERE id=:id');
        $this->save($stmt, $vehicle + ['id' => $id]);
    }

    public function delete(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM rental_vehicle WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    public function rent(int $vehicleId, int $userId, int $days): int
    {
        if ($vehicleId < 1 || $userId < 1 || $days < 1 || $days > 30) throw new RuntimeException('Invalid rental request.');
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare("SELECT status FROM rental_vehicle WHERE id = ? FOR UPDATE");
            $stmt->execute([$vehicleId]);
            if ($stmt->fetchColumn() !== 'available') {
                throw new RuntimeException('This vehicle is no longer available.');
            }
            $stmt = $this->db->prepare("INSERT INTO vehicle_rental (vehicle_id, user_id, rented_at, due_at, rental_days, status, payment_status) VALUES (?, ?, NULL, NULL, ?, 'pending_payment', 'unpaid')");
            $stmt->execute([$vehicleId, $userId, $days]);
            $rentalId = (int) $this->db->lastInsertId();
            $stmt = $this->db->prepare("UPDATE rental_vehicle SET status = 'rented' WHERE id = ? AND status = 'available'");
            $stmt->execute([$vehicleId]);
            if ($stmt->rowCount() !== 1) throw new RuntimeException('This vehicle is no longer available.');
            $this->db->commit();
            return $rentalId;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    public function pendingRental(int $rentalId, int $userId): ?array
    {
        $stmt = $this->db->prepare("SELECT r.*, v.name, v.type, v.location, v.price_per_day, u.username, u.email
            FROM vehicle_rental r JOIN rental_vehicle v ON v.id = r.vehicle_id JOIN users u ON u.id = r.user_id
            WHERE r.id = ? AND r.user_id = ? AND r.status = 'pending_payment'");
        $stmt->execute([$rentalId, $userId]);
        return $stmt->fetch() ?: null;
    }

    public function cancelPendingRental(int $rentalId, ?int $userId = null): bool
    {
        $this->db->beginTransaction();
        try {
            $sql = "SELECT vehicle_id FROM vehicle_rental WHERE id = ? AND status = 'pending_payment'" . ($userId === null ? '' : ' AND user_id = ?') . ' FOR UPDATE';
            $stmt = $this->db->prepare($sql);
            $stmt->execute($userId === null ? [$rentalId] : [$rentalId, $userId]);
            $vehicleId = $stmt->fetchColumn();
            if (!$vehicleId) { $this->db->rollBack(); return false; }
            $stmt = $this->db->prepare("UPDATE vehicle_rental SET status = 'cancelled' WHERE id = ? AND status = 'pending_payment'");
            $stmt->execute([$rentalId]);
            $stmt = $this->db->prepare("UPDATE rental_vehicle SET status = 'available' WHERE id = ? AND status = 'rented'");
            $stmt->execute([(int) $vehicleId]);
            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    public function completeDemoPayment(int $rentalId, int $userId, string $payerName, string $payerPhone): ?string
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare("SELECT r.vehicle_id, r.rental_days, v.price_per_day FROM vehicle_rental r
                JOIN rental_vehicle v ON v.id = r.vehicle_id
                WHERE r.id = ? AND r.user_id = ? AND r.status = 'pending_payment' FOR UPDATE");
            $stmt->execute([$rentalId, $userId]);
            $rental = $stmt->fetch();
            if (!$rental) { $this->db->rollBack(); return null; }
            $amount = round((float) $rental['price_per_day'] * (int) $rental['rental_days'], 2);
            $reference = 'D17-DEMO-' . strtoupper(bin2hex(random_bytes(4)));
            $stmt = $this->db->prepare("UPDATE vehicle_rental SET status = 'active', payment_status = 'demo_paid',
                rented_at = NOW(), due_at = DATE_ADD(NOW(), INTERVAL rental_days DAY), paid_at = NOW(), amount_paid = ?,
                payer_name = ?, payer_phone = ?, payment_reference = ? WHERE id = ? AND status = 'pending_payment'");
            $stmt->execute([$amount, $payerName, $payerPhone, $reference, $rentalId]);
            $this->db->commit();
            return $reference;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    public function rentalReceipt(int $rentalId, ?int $userId = null): ?array
    {
        $sql = "SELECT r.*, v.name, v.type, v.location, v.price_per_day, u.username, u.email
            FROM vehicle_rental r JOIN rental_vehicle v ON v.id = r.vehicle_id JOIN users u ON u.id = r.user_id
            WHERE r.id = ? AND r.payment_status = 'demo_paid'";
        $params = [$rentalId];
        if ($userId !== null) { $sql .= ' AND r.user_id = ?'; $params[] = $userId; }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch() ?: null;
    }

    public function returnRental(int $rentalId, ?int $userId = null): bool
    {
        $this->db->beginTransaction();
        try {
            $sql = "SELECT vehicle_id FROM vehicle_rental WHERE id = ? AND status = 'active'" . ($userId === null ? '' : ' AND user_id = ?') . ' FOR UPDATE';
            $stmt = $this->db->prepare($sql);
            $stmt->execute($userId === null ? [$rentalId] : [$rentalId, $userId]);
            $vehicleId = $stmt->fetchColumn();
            if (!$vehicleId) {
                $this->db->rollBack();
                return false;
            }
            $stmt = $this->db->prepare("UPDATE vehicle_rental SET status = 'returned', returned_at = NOW() WHERE id = ? AND status = 'active'");
            $stmt->execute([$rentalId]);
            $stmt = $this->db->prepare("UPDATE rental_vehicle SET status = 'available' WHERE id = ? AND status = 'rented'");
            $stmt->execute([(int) $vehicleId]);
            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    public function activeRentals(?int $userId = null): array
    {
        $sql = "SELECT r.id AS rental_id, r.user_id, r.rented_at, r.due_at, r.status AS rental_status,
                       r.amount_paid, r.payment_reference, r.payment_status, v.id AS vehicle_id, v.name, v.type, v.location, v.price_per_day, u.username, u.email
                FROM vehicle_rental r
                JOIN rental_vehicle v ON v.id = r.vehicle_id
                JOIN users u ON u.id = r.user_id
                WHERE r.status = 'active'";
        if ($userId !== null) $sql .= ' AND r.user_id = :user_id';
        $sql .= ' ORDER BY r.due_at ASC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($userId === null ? [] : ['user_id' => $userId]);
        return $stmt->fetchAll();
    }

    public function pendingRentals(): array
    {
        $stmt = $this->db->query("SELECT r.id AS rental_id, r.user_id, r.rental_days, r.created_at,
            v.id AS vehicle_id, v.name, v.type, v.location, v.price_per_day, u.username, u.email
            FROM vehicle_rental r JOIN rental_vehicle v ON v.id = r.vehicle_id JOIN users u ON u.id = r.user_id
            WHERE r.status = 'pending_payment' ORDER BY r.created_at ASC");
        return $stmt->fetchAll();
    }

    private function save(PDOStatement $stmt, array $vehicle): void
    {
        $stmt->execute([
            'name' => $vehicle['name'], 'type' => $vehicle['type'],
            'location' => $vehicle['location'], 'details' => $vehicle['details'] ?: null,
            'price' => $vehicle['price'], 'status' => $vehicle['status'],
            'latitude' => $vehicle['latitude'] ?? null, 'longitude' => $vehicle['longitude'] ?? null,
        ] + (isset($vehicle['id']) ? ['id' => $vehicle['id']] : []));
    }
}
