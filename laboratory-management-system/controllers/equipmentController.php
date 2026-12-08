<?php
require_once __DIR__ . '/../models/Equipment.php';
require_once __DIR__ . '/../models/AuditLog.php';

class EquipmentController {
    private Equipment $model;
    private AuditLog  $audit;

    public function __construct() {
        $this->model = new Equipment();
        $this->audit = new AuditLog();
    }

    public function index(): array {
        return $this->model->getAll();
    }

    public function getPaginated(int $page = 1, int $perPage = 15): array {
        return $this->model->getPaginated($page, $perPage);
    }

    public function countAll(): int {
        return $this->model->countAll();
    }

    public function show(int $id): array|false {
        return $this->model->getById($id);
    }

    public function store(array $post): array {
        $errors = $this->validate($post);
        if (!empty($errors)) return ['success' => false, 'errors' => $errors];

        $post['added_by'] = $_SESSION['user_id'] ?? null;
        $id = $this->model->create($post);
        $this->audit->log('create', 'equipment', $id, 'Added equipment: ' . $post['name']);
        return ['success' => true, 'id' => $id, 'message' => 'Equipment added successfully.'];
    }

    public function update(int $id, array $post): array {
        $errors = $this->validate($post);
        if (!empty($errors)) return ['success' => false, 'errors' => $errors];

        $this->model->update($id, $post);
        $this->audit->log('update', 'equipment', $id, 'Updated equipment: ' . $post['name']);
        return ['success' => true, 'message' => 'Equipment updated successfully.'];
    }

    public function destroy(int $id): array {
        $eq = $this->model->getById($id);
        $this->model->delete($id);
        $this->audit->log('delete', 'equipment', $id, 'Deleted equipment: ' . ($eq['name'] ?? $id));
        return ['success' => true, 'message' => 'Equipment deleted.'];
    }

    private function validate(array $data): array {
        $errors = [];
        if (empty(trim($data['name']     ?? ''))) $errors[] = 'Equipment name is required.';
        if (empty(trim($data['category'] ?? ''))) $errors[] = 'Category is required.';
        return $errors;
    }
}
