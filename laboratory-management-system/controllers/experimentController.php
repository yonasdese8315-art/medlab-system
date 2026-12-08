<?php
require_once __DIR__ . '/../models/Experiment.php';
require_once __DIR__ . '/../models/AuditLog.php';

class ExperimentController {
    private Experiment $model;
    private AuditLog   $audit;

    public function __construct() {
        $this->model = new Experiment();
        $this->audit = new AuditLog();
    }

    public function index(): array {
        return $this->model->getAll();
    }

    public function getPaginated(int $page = 1, int $perPage = 15): array {
        return $this->model->getPaginated($page, $perPage);
    }

    public function getByResearcher(int $userId, int $page = 1, int $perPage = 15): array {
        return $this->model->getPaginatedByResearcher($userId, $page, $perPage);
    }

    public function countByResearcher(int $userId): int {
        return $this->model->countByResearcher($userId);
    }

    public function countAll(): int {
        return $this->model->countAll();
    }

    public function show(int $id): array|false {
        return $this->model->getById($id);
    }

    public function getLinkedEquipmentIds(int $id): array {
        return $this->model->getLinkedEquipmentIds($id);
    }

    public function store(array $post): array {
        $errors = $this->validate($post);
        if (!empty($errors)) return ['success' => false, 'errors' => $errors];

        $post['researcher_id'] = $_SESSION['user_id'] ?? null;
        $id = $this->model->create($post);

        $equipIds = array_filter(array_map('intval', (array)($post['equipment_ids'] ?? [])));
        $this->model->syncEquipment($id, $equipIds);

        $this->audit->log('create', 'experiments', $id, 'Added experiment: ' . $post['title']);
        return ['success' => true, 'id' => $id, 'message' => 'Experiment added successfully.'];
    }

    public function update(int $id, array $post): array {
        $errors = $this->validate($post);
        if (!empty($errors)) return ['success' => false, 'errors' => $errors];

        $this->model->update($id, $post);

        $equipIds = array_filter(array_map('intval', (array)($post['equipment_ids'] ?? [])));
        $this->model->syncEquipment($id, $equipIds);

        $this->audit->log('update', 'experiments', $id, 'Updated experiment: ' . $post['title']);
        return ['success' => true, 'message' => 'Experiment updated successfully.'];
    }

    public function destroy(int $id): array {
        $exp = $this->model->getById($id);
        $this->model->delete($id);
        $this->audit->log('delete', 'experiments', $id, 'Deleted experiment: ' . ($exp['title'] ?? $id));
        return ['success' => true, 'message' => 'Experiment deleted.'];
    }

    private function validate(array $data): array {
        $errors = [];
        if (empty(trim($data['title']      ?? ''))) $errors[] = 'Title is required.';
        if (empty(trim($data['start_date'] ?? ''))) $errors[] = 'Start date is required.';
        if (!empty($data['start_date']) && !empty($data['end_date'])) {
            if ($data['end_date'] < $data['start_date']) {
                $errors[] = 'End date cannot be before start date.';
            }
        }
        return $errors;
    }
}
