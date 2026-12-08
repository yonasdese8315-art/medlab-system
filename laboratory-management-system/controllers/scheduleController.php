<?php
require_once __DIR__ . '/../models/Schedule.php';
require_once __DIR__ . '/../models/Equipment.php';
require_once __DIR__ . '/../models/AuditLog.php';

class ScheduleController {
    private Schedule   $model;
    private AuditLog   $audit;
    private Equipment  $equipModel;

    public function __construct() {
        $this->model      = new Schedule();
        $this->audit      = new AuditLog();
        $this->equipModel = new Equipment();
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

    public function upcoming(): array {
        return $this->model->getUpcoming();
    }

    public function store(array $post): array {
        $errors = $this->validate($post);
        if (!empty($errors)) return ['success' => false, 'errors' => $errors];

        $equipId = (int)($post['equipment_id'] ?? 0);

        // If equipment selected, verify it actually exists in the database
        if ($equipId) {
            $equip = $this->equipModel->getById($equipId);
            if (!$equip) {
                // Equipment ID doesn't exist — treat as no equipment selected
                $equipId = 0;
                $post['equipment_id'] = null;
            } else {
                $conflict = $this->model->findConflict($equipId, $post['scheduled_date'], $post['start_time'], $post['end_time']);
                if ($conflict) {
                    $who  = $conflict['booked_by_name'] ?? 'someone';
                    $from = substr($conflict['start_time'], 0, 5);
                    $to   = substr($conflict['end_time'],   0, 5);
                    return ['success' => false, 'errors' => ["Equipment is already booked on {$post['scheduled_date']} from {$from} to {$to} by {$who}."]];
                }
            }
        } else {
            $post['equipment_id'] = null;
        }

        $post['booked_by'] = $_SESSION['user_id'] ?? null;
        // The form field "notes" serves as both purpose and notes
        $post['purpose']   = trim($post['notes'] ?? '');
        $id = $this->model->create($post);
        $this->audit->log('create', 'lab_schedules', $id, 'Created schedule: ' . $post['title']);
        return ['success' => true, 'id' => $id, 'message' => 'Schedule created successfully.'];
    }

    public function update(int $id, array $post): array {
        $errors = $this->validate($post);
        if (!empty($errors)) return ['success' => false, 'errors' => $errors];

        $equipId = (int)($post['equipment_id'] ?? 0);

        // If equipment selected, verify it actually exists in the database
        if ($equipId) {
            $equip = $this->equipModel->getById($equipId);
            if (!$equip) {
                $equipId = 0;
                $post['equipment_id'] = null;
            } else {
                $conflict = $this->model->findConflict($equipId, $post['scheduled_date'], $post['start_time'], $post['end_time'], $id);
                if ($conflict) {
                    $who  = $conflict['booked_by_name'] ?? 'someone';
                    $from = substr($conflict['start_time'], 0, 5);
                    $to   = substr($conflict['end_time'],   0, 5);
                    return ['success' => false, 'errors' => ["Equipment is already booked on {$post['scheduled_date']} from {$from} to {$to} by {$who}."]];
                }
            }
        } else {
            $post['equipment_id'] = null;
        }

        $post['purpose'] = trim($post['notes'] ?? '');
        $this->model->update($id, $post);
        $this->audit->log('update', 'lab_schedules', $id, 'Updated schedule: ' . $post['title']);
        return ['success' => true, 'message' => 'Schedule updated successfully.'];
    }

    public function destroy(int $id): array {
        $sched = $this->model->getById($id);
        $this->model->delete($id);
        $this->audit->log('delete', 'lab_schedules', $id, 'Deleted schedule: ' . ($sched['title'] ?? $id));
        return ['success' => true, 'message' => 'Schedule deleted.'];
    }

    private function validate(array $data): array {
        $errors = [];
        if (empty(trim($data['title']          ?? ''))) $errors[] = 'Title is required.';
        if (empty(trim($data['scheduled_date'] ?? ''))) $errors[] = 'Date is required.';
        if (empty(trim($data['start_time']     ?? ''))) $errors[] = 'Start time is required.';
        if (empty(trim($data['end_time']       ?? ''))) $errors[] = 'End time is required.';
        if (!empty($data['start_time']) && !empty($data['end_time'])) {
            if ($data['end_time'] <= $data['start_time']) {
                $errors[] = 'End time must be after start time.';
            }
        }
        return $errors;
    }
}
