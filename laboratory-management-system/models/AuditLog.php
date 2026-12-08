<?php
require_once __DIR__ . '/../config/database.php';

class AuditLog {
    private PDO $db;

    public function __construct() {
        $this->db = getDB();
    }

    /**
     * Record an action in the audit log.
     */
    public function log(string $action, string $entity, ?int $entityId = null, ?string $description = null): void {
        $stmt = $this->db->prepare(
            "INSERT INTO audit_logs (user_id, user_name, action, entity, entity_id, description, ip_address)
             VALUES (:user_id, :user_name, :action, :entity, :entity_id, :description, :ip)"
        );
        $stmt->execute([
            ':user_id'     => $_SESSION['user_id']   ?? null,
            ':user_name'   => $_SESSION['user_name'] ?? null,
            ':action'      => $action,
            ':entity'      => $entity,
            ':entity_id'   => $entityId,
            ':description' => $description,
            ':ip'          => $_SERVER['REMOTE_ADDR'] ?? null,
        ]);
    }

    public function getRecent(int $limit = 50): array {
        $stmt = $this->db->prepare(
            "SELECT * FROM audit_logs ORDER BY created_at DESC LIMIT :lim"
        );
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getPaginated(int $page = 1, int $perPage = 20): array {
        $offset = ($page - 1) * $perPage;
        $stmt = $this->db->prepare(
            "SELECT * FROM audit_logs ORDER BY created_at DESC LIMIT :limit OFFSET :offset"
        );
        $stmt->bindValue(':limit',  $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset,  PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function countAll(): int {
        return (int) $this->db->query("SELECT COUNT(*) FROM audit_logs")->fetchColumn();
    }

    public function getByUser(int $userId, int $limit = 8): array {
        $stmt = $this->db->prepare(
            "SELECT * FROM audit_logs WHERE user_id = :uid ORDER BY created_at DESC LIMIT :lim"
        );
        $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':lim', $limit,  PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
