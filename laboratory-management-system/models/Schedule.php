<?php
require_once __DIR__ . '/../config/database.php';

class Schedule {
    private PDO $db;

    public function __construct() {
        $this->db = getDB();
    }

    // ── Pagination helper ──────────────────────────────────────────────────
    public function countAll(): int {
        return (int) $this->db->query("SELECT COUNT(*) FROM lab_schedules")->fetchColumn();
    }

    public function getPaginated(int $page = 1, int $perPage = 15): array {
        $offset = ($page - 1) * $perPage;
        $stmt = $this->db->prepare(
            "SELECT s.*, e.name AS equipment_name, u.full_name AS booked_by_name
             FROM lab_schedules s
             LEFT JOIN equipment e ON e.id = s.equipment_id
             LEFT JOIN users u ON u.id = s.booked_by
             ORDER BY s.scheduled_date DESC, s.start_time ASC
             LIMIT :limit OFFSET :offset"
        );
        $stmt->bindValue(':limit',  $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset,  PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getAll(): array {
        return $this->db->query(
            "SELECT s.*, e.name AS equipment_name, u.full_name AS booked_by_name
             FROM lab_schedules s
             LEFT JOIN equipment e ON e.id = s.equipment_id
             LEFT JOIN users u ON u.id = s.booked_by
             ORDER BY s.scheduled_date DESC, s.start_time ASC"
        )->fetchAll();
    }

    public function getById(int $id): array|false {
        $stmt = $this->db->prepare(
            "SELECT s.*, e.name AS equipment_name, u.full_name AS booked_by_name
             FROM lab_schedules s
             LEFT JOIN equipment e ON e.id = s.equipment_id
             LEFT JOIN users u ON u.id = s.booked_by
             WHERE s.id = :id LIMIT 1"
        );
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    public function getUpcoming(): array {
        return $this->db->query(
            "SELECT s.*, e.name AS equipment_name, u.full_name AS booked_by_name
             FROM lab_schedules s
             LEFT JOIN equipment e ON e.id = s.equipment_id
             LEFT JOIN users u ON u.id = s.booked_by
             WHERE s.scheduled_date >= CURDATE()
               AND s.status = 'Scheduled'
             ORDER BY s.scheduled_date ASC, s.start_time ASC
             LIMIT 10"
        )->fetchAll();
    }

    // ── Conflict detection ─────────────────────────────────────────────────
    /**
     * Check if a given equipment is already booked during the requested time slot.
     * Excludes the record with $excludeId (used when editing).
     * Returns the conflicting row or false.
     */
    public function findConflict(
        int    $equipmentId,
        string $date,
        string $startTime,
        string $endTime,
        int    $excludeId = 0
    ): array|false {
        if (!$equipmentId) return false;

        $stmt = $this->db->prepare(
            "SELECT s.*, u.full_name AS booked_by_name
             FROM lab_schedules s
             LEFT JOIN users u ON u.id = s.booked_by
             WHERE s.equipment_id   = :eq_id
               AND s.scheduled_date = :date
               AND s.status NOT IN ('Cancelled', 'Done')
               AND s.id            != :exclude
               AND s.start_time     < :end_time
               AND s.end_time       > :start_time
             LIMIT 1"
        );
        $stmt->execute([
            ':eq_id'      => $equipmentId,
            ':date'       => $date,
            ':start_time' => $startTime,
            ':end_time'   => $endTime,
            ':exclude'    => $excludeId,
        ]);
        return $stmt->fetch();
    }

    public function create(array $data): int {
        $stmt = $this->db->prepare(
            "INSERT INTO lab_schedules (title, equipment_id, scheduled_date, start_time, end_time, purpose, booked_by, status, notes)
             VALUES (:title, :equipment_id, :scheduled_date, :start_time, :end_time, :purpose, :booked_by, :status, :notes)"
        );
        $stmt->execute([
            ':title'          => $data['title'],
            ':equipment_id'   => $data['equipment_id']   ?? null,
            ':scheduled_date' => $data['scheduled_date'],
            ':start_time'     => $data['start_time'],
            ':end_time'       => $data['end_time'],
            ':purpose'        => $data['purpose']        ?? null,
            ':booked_by'      => $data['booked_by']      ?? null,
            ':status'         => $data['status']         ?? 'Scheduled',
            ':notes'          => $data['notes']          ?? null,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool {
        $stmt = $this->db->prepare(
            "UPDATE lab_schedules SET title=:title, equipment_id=:equipment_id,
             scheduled_date=:scheduled_date, start_time=:start_time, end_time=:end_time,
             purpose=:purpose, status=:status, notes=:notes WHERE id=:id"
        );
        return $stmt->execute([
            ':title'          => $data['title'],
            ':equipment_id'   => $data['equipment_id']   ?? null,
            ':scheduled_date' => $data['scheduled_date'],
            ':start_time'     => $data['start_time'],
            ':end_time'       => $data['end_time'],
            ':purpose'        => $data['purpose']        ?? null,
            ':status'         => $data['status']         ?? 'Scheduled',
            ':notes'          => $data['notes']          ?? null,
            ':id'             => $id,
        ]);
    }

    public function delete(int $id): bool {
        $stmt = $this->db->prepare("DELETE FROM lab_schedules WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }
}
