<?php
require_once __DIR__ . '/../config/database.php';

class Experiment {
    private PDO $db;

    public function __construct() {
        $this->db = getDB();
    }

    // ── Pagination helper ──────────────────────────────────────────────────
    public function countAll(): int {
        return (int) $this->db->query("SELECT COUNT(*) FROM experiments")->fetchColumn();
    }

    public function countByResearcher(int $userId): int {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM experiments WHERE researcher_id = :uid");
        $stmt->execute([':uid' => $userId]);
        return (int) $stmt->fetchColumn();
    }

    public function getPaginated(int $page = 1, int $perPage = 15): array {
        $offset = ($page - 1) * $perPage;
        $stmt = $this->db->prepare(
            "SELECT ex.*, u.full_name AS researcher_name
             FROM experiments ex
             LEFT JOIN users u ON u.id = ex.researcher_id
             ORDER BY ex.created_at DESC
             LIMIT :limit OFFSET :offset"
        );
        $stmt->bindValue(':limit',  $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset,  PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getPaginatedByResearcher(int $userId, int $page = 1, int $perPage = 15): array {
        $offset = ($page - 1) * $perPage;
        $stmt = $this->db->prepare(
            "SELECT ex.*, u.full_name AS researcher_name
             FROM experiments ex
             LEFT JOIN users u ON u.id = ex.researcher_id
             WHERE ex.researcher_id = :uid
             ORDER BY ex.created_at DESC
             LIMIT :limit OFFSET :offset"
        );
        $stmt->bindValue(':uid',    $userId,  PDO::PARAM_INT);
        $stmt->bindValue(':limit',  $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset,  PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getAll(): array {
        return $this->db->query(
            "SELECT ex.*, u.full_name AS researcher_name
             FROM experiments ex
             LEFT JOIN users u ON u.id = ex.researcher_id
             ORDER BY ex.created_at DESC"
        )->fetchAll();
    }

    public function getById(int $id): array|false {
        $stmt = $this->db->prepare(
            "SELECT ex.*, u.full_name AS researcher_name
             FROM experiments ex
             LEFT JOIN users u ON u.id = ex.researcher_id
             WHERE ex.id = :id LIMIT 1"
        );
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    public function getRecent(int $limit = 5): array {
        $stmt = $this->db->prepare(
            "SELECT ex.*, u.full_name AS researcher_name
             FROM experiments ex
             LEFT JOIN users u ON u.id = ex.researcher_id
             ORDER BY ex.created_at DESC LIMIT :lim"
        );
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    // ── Equipment linking ──────────────────────────────────────────────────
    /**
     * Get all equipment IDs linked to an experiment.
     */
    public function getLinkedEquipmentIds(int $experimentId): array {
        $stmt = $this->db->prepare(
            "SELECT equipment_id FROM experiment_equipment WHERE experiment_id = :id"
        );
        $stmt->execute([':id' => $experimentId]);
        return array_column($stmt->fetchAll(), 'equipment_id');
    }

    /**
     * Get full equipment rows linked to an experiment.
     */
    public function getLinkedEquipment(int $experimentId): array {
        $stmt = $this->db->prepare(
            "SELECT e.id, e.name, e.category, e.status
             FROM equipment e
             INNER JOIN experiment_equipment ee ON ee.equipment_id = e.id
             WHERE ee.experiment_id = :id
             ORDER BY e.name ASC"
        );
        $stmt->execute([':id' => $experimentId]);
        return $stmt->fetchAll();
    }

    /**
     * Sync the equipment linked to an experiment (replaces existing links).
     */
    public function syncEquipment(int $experimentId, array $equipmentIds): void {
        // Remove old links
        $del = $this->db->prepare("DELETE FROM experiment_equipment WHERE experiment_id = :id");
        $del->execute([':id' => $experimentId]);

        if (empty($equipmentIds)) return;

        $ins = $this->db->prepare(
            "INSERT IGNORE INTO experiment_equipment (experiment_id, equipment_id) VALUES (:exp_id, :eq_id)"
        );
        foreach ($equipmentIds as $eqId) {
            $eqId = (int) $eqId;
            if ($eqId > 0) {
                $ins->execute([':exp_id' => $experimentId, ':eq_id' => $eqId]);
            }
        }
    }

    public function create(array $data): int {
        $stmt = $this->db->prepare(
            "INSERT INTO experiments (title, description, researcher_id, start_date, end_date, status, results, notes)
             VALUES (:title, :description, :researcher_id, :start_date, :end_date, :status, :results, :notes)"
        );
        $stmt->execute([
            ':title'         => $data['title'],
            ':description'   => $data['description']  ?? null,
            ':researcher_id' => $data['researcher_id'] ?? null,
            ':start_date'    => $data['start_date'],
            ':end_date'      => (!empty($data['end_date']) ? $data['end_date'] : null),
            ':status'        => $data['status']        ?? 'Ongoing',
            ':results'       => $data['results']       ?? null,
            ':notes'         => $data['notes']         ?? null,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool {
        $stmt = $this->db->prepare(
            "UPDATE experiments SET title=:title, description=:description,
             researcher_id=:researcher_id, start_date=:start_date, end_date=:end_date,
             status=:status, results=:results, notes=:notes WHERE id=:id"
        );
        return $stmt->execute([
            ':title'         => $data['title'],
            ':description'   => $data['description']  ?? null,
            ':researcher_id' => $data['researcher_id'] ?? null,
            ':start_date'    => $data['start_date'],
            ':end_date'      => (!empty($data['end_date']) ? $data['end_date'] : null),
            ':status'        => $data['status']        ?? 'Ongoing',
            ':results'       => $data['results']       ?? null,
            ':notes'         => $data['notes']         ?? null,
            ':id'            => $id,
        ]);
    }

    public function delete(int $id): bool {
        $stmt = $this->db->prepare("DELETE FROM experiments WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    public function countByStatus(): array {
        return $this->db->query(
            "SELECT status, COUNT(*) AS total FROM experiments GROUP BY status"
        )->fetchAll();
    }
}
