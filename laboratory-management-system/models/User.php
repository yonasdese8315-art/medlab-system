<?php
require_once __DIR__ . '/../config/database.php';

class User {
    private PDO $db;

    public function __construct() {
        $this->db = getDB();
    }

    public function findByUsername(string $username): array|false {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE username = :u LIMIT 1");
        $stmt->execute([':u' => $username]);
        return $stmt->fetch();
    }

    public function findByUsernameOrEmail(string $input): array|false {
        $stmt = $this->db->prepare(
            "SELECT * FROM users WHERE username = :u OR email = :e LIMIT 1"
        );
        $stmt->execute([':u' => $input, ':e' => $input]);
        return $stmt->fetch();
    }

    public function getAll(): array {
        return $this->db->query(
            "SELECT id, full_name, username, role, email, created_at FROM users ORDER BY full_name ASC"
        )->fetchAll();
    }

    public function getById(int $id): array|false {
        $stmt = $this->db->prepare("SELECT id, full_name, username, role, email, created_at FROM users WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    public function create(array $data): int {
        $stmt = $this->db->prepare(
            "INSERT INTO users (full_name, username, password_hash, role, email)
             VALUES (:full_name, :username, :password_hash, :role, :email)"
        );
        $stmt->execute([
            ':full_name'     => $data['full_name'],
            ':username'      => $data['username'],
            ':password_hash' => $data['password_hash'] ?? $data['password'],
            ':role'          => $data['role'] ?? 'Researcher',
            ':email'         => $data['email'] ?? null,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool {
        $stmt = $this->db->prepare(
            "UPDATE users SET full_name=:full_name, role=:role, email=:email WHERE id=:id"
        );
        return $stmt->execute([
            ':full_name' => $data['full_name'],
            ':role'      => $data['role'],
            ':email'     => $data['email'] ?? null,
            ':id'        => $id,
        ]);
    }

    public function updatePassword(int $id, string $newPassword): bool {
        $stmt = $this->db->prepare("UPDATE users SET password_hash=:h WHERE id=:id");
        return $stmt->execute([':h' => $newPassword, ':id' => $id]);
    }

    public function delete(int $id): bool {
        $stmt = $this->db->prepare("DELETE FROM users WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    public function countAll(): int {
        return (int) $this->db->query("SELECT COUNT(*) FROM users")->fetchColumn();
    }
}
