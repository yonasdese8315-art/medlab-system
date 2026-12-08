<?php
require_once __DIR__ . '/../config/database.php';

class Equipment {
    private PDO $db;

    public function __construct() {
        $this->db = getDB();
    }

    // ── Pagination helper ──────────────────────────────────────────────────
    public function countAll(): int {
        return (int) $this->db->query("SELECT COUNT(*) FROM equipment")->fetchColumn();
    }

    public function getPaginated(int $page = 1, int $perPage = 15): array {
        $offset = ($page - 1) * $perPage;
        $stmt = $this->db->prepare(
            "SELECT e.*, u.full_name AS added_by_name
             FROM equipment e
             LEFT JOIN users u ON u.id = e.added_by
             ORDER BY e.created_at DESC
             LIMIT :limit OFFSET :offset"
        );
        $stmt->bindValue(':limit',  $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset,  PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getAll(): array {
        return $this->db->query(
            "SELECT e.*, u.full_name AS added_by_name
             FROM equipment e
             LEFT JOIN users u ON u.id = e.added_by
             ORDER BY e.created_at DESC"
        )->fetchAll();
    }

    public function getById(int $id): array|false {
        $stmt = $this->db->prepare("SELECT * FROM equipment WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    public function create(array $data): int {
        $stmt = $this->db->prepare(
            "INSERT INTO equipment (name, category, model, serial_number, location, status, purchase_date, warranty_expiry, last_calibrated, next_calibration, notes, added_by)
             VALUES (:name, :category, :model, :serial_number, :location, :status, :purchase_date, :warranty_expiry, :last_calibrated, :next_calibration, :notes, :added_by)"
        );
        $stmt->execute([
            ':name'             => $data['name'],
            ':category'         => $data['category'],
            ':model'            => $data['model']            ?? null,
            ':serial_number'    => $data['serial_number']    ?? null,
            ':location'         => $data['location']         ?? null,
            ':status'           => $data['status']           ?? 'Available',
            ':purchase_date'    => $data['purchase_date']    ?? null,
            ':warranty_expiry'  => $data['warranty_expiry']  ?? null,
            ':last_calibrated'  => $data['last_calibrated']  ?? null,
            ':next_calibration' => $data['next_calibration'] ?? null,
            ':notes'            => $data['notes']            ?? null,
            ':added_by'         => $data['added_by']         ?? null,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool {
        $stmt = $this->db->prepare(
            "UPDATE equipment SET name=:name, category=:category, model=:model,
             serial_number=:serial_number, location=:location, status=:status,
             purchase_date=:purchase_date, warranty_expiry=:warranty_expiry,
             last_calibrated=:last_calibrated, next_calibration=:next_calibration, notes=:notes
             WHERE id=:id"
        );
        return $stmt->execute([
            ':name'             => $data['name'],
            ':category'         => $data['category'],
            ':model'            => $data['model']            ?? null,
            ':serial_number'    => $data['serial_number']    ?? null,
            ':location'         => $data['location']         ?? null,
            ':status'           => $data['status']           ?? 'Available',
            ':purchase_date'    => $data['purchase_date']    ?? null,
            ':warranty_expiry'  => $data['warranty_expiry']  ?? null,
            ':last_calibrated'  => $data['last_calibrated']  ?? null,
            ':next_calibration' => $data['next_calibration'] ?? null,
            ':notes'            => $data['notes']            ?? null,
            ':id'               => $id,
        ]);
    }

    public function delete(int $id): bool {
        $stmt = $this->db->prepare("DELETE FROM equipment WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    public function countByStatus(): array {
        return $this->db->query(
            "SELECT status, COUNT(*) AS total FROM equipment GROUP BY status"
        )->fetchAll();
    }

    public function getCalibrationDue(int $days = 30): array {
        try {
            $stmt = $this->db->prepare(
                "SELECT * FROM equipment
                 WHERE next_calibration IS NOT NULL
                   AND next_calibration <= DATE_ADD(CURDATE(), INTERVAL :days DAY)
                   AND status != 'Retired'
                 ORDER BY next_calibration ASC"
            );
            $stmt->bindValue(':days', $days, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            // Column may not exist yet — return empty rather than crash
            error_log('getCalibrationDue error: ' . $e->getMessage());
            return [];
        }
    }

    public function getWarrantyExpiring(int $days = 90): array {
        try {
            $stmt = $this->db->prepare(
                "SELECT * FROM equipment
                 WHERE warranty_expiry IS NOT NULL
                   AND warranty_expiry <= DATE_ADD(CURDATE(), INTERVAL :days DAY)
                   AND warranty_expiry >= CURDATE()
                   AND status != 'Retired'
                 ORDER BY warranty_expiry ASC"
            );
            $stmt->bindValue(':days', $days, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            // Column may not exist yet — return empty rather than crash
            error_log('getWarrantyExpiring error: ' . $e->getMessage());
            return [];
        }
    }
}
