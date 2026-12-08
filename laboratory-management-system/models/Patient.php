
<?php
require_once __DIR__ . '/../config/database.php';

class Patient {
    private PDO $db;

    public function __construct() {
        $this->db = getDB();
    }

    /* ── Patient profile ─────────────────────────────── */
    public function getByUserId(int $userId): array|false {
        $stmt = $this->db->prepare(
            "SELECT p.*, u.full_name, u.username, u.email, u.created_at AS registered_at
             FROM patients p
             JOIN users u ON u.id = p.user_id
             WHERE p.user_id = :uid LIMIT 1"
        );
        $stmt->execute([':uid' => $userId]);
        return $stmt->fetch();
    }

    public function getById(int $id): array|false {
        $stmt = $this->db->prepare(
            "SELECT p.*, u.full_name, u.username, u.email
             FROM patients p JOIN users u ON u.id = p.user_id
             WHERE p.id = :id LIMIT 1"
        );
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    public function getAll(): array {
        return $this->db->query(
            "SELECT p.*, u.full_name, u.username, u.email, u.created_at AS registered_at
             FROM patients p JOIN users u ON u.id = p.user_id
             ORDER BY u.created_at DESC"
        )->fetchAll();
    }

    public function createOrUpdate(int $userId, array $data): void {
        $stmt = $this->db->prepare(
            "INSERT INTO patients (user_id, date_of_birth, gender, phone, address, blood_group, emergency_contact, emergency_phone, medical_notes)
             VALUES (:uid, :dob, :gender, :phone, :address, :blood, :ec, :ep, :mn)
             ON DUPLICATE KEY UPDATE
               date_of_birth=VALUES(date_of_birth), gender=VALUES(gender),
               phone=VALUES(phone), address=VALUES(address), blood_group=VALUES(blood_group),
               emergency_contact=VALUES(emergency_contact), emergency_phone=VALUES(emergency_phone),
               medical_notes=VALUES(medical_notes)"
        );
        $stmt->execute([
            ':uid'    => $userId,
            ':dob'    => ($data['date_of_birth']    ?? '') ?: null,
            ':gender' => ($data['gender']           ?? '') ?: null,
            ':phone'  => ($data['phone']            ?? '') ?: null,
            ':address'=> ($data['address']          ?? '') ?: null,
            ':blood'  => ($data['blood_group']      ?? '') ?: null,
            ':ec'     => ($data['emergency_contact'] ?? '') ?: null,
            ':ep'     => ($data['emergency_phone']  ?? '') ?: null,
            ':mn'     => ($data['medical_notes']    ?? '') ?: null,
        ]);
    }

    public function countAll(): int {
        return (int) $this->db->query("SELECT COUNT(*) FROM patients")->fetchColumn();
    }

    /* ── Lab tests catalog ───────────────────────────── */
    public function getAllTests(): array {
        return $this->db->query(
            "SELECT * FROM lab_tests WHERE is_active = 1 ORDER BY category, name"
        )->fetchAll();
    }

    public function getTestById(int $id): array|false {
        $stmt = $this->db->prepare("SELECT * FROM lab_tests WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    /* ── Test requests ───────────────────────────────── */
    public function getRequestsByPatient(int $patientId): array {
        $stmt = $this->db->prepare(
            "SELECT tr.*, lt.name AS test_name, lt.code AS test_code, lt.category,
                    lt.normal_range, lt.unit,
                    u.full_name AS requested_by_name
             FROM test_requests tr
             JOIN lab_tests lt ON lt.id = tr.test_id
             LEFT JOIN users u ON u.id = tr.requested_by
             WHERE tr.patient_id = :pid
             ORDER BY tr.created_at DESC"
        );
        $stmt->execute([':pid' => $patientId]);
        return $stmt->fetchAll();
    }

    public function getAllRequests(): array {
        return $this->db->query(
            "SELECT tr.*, lt.name AS test_name, lt.code AS test_code, lt.category,
                    u.full_name AS patient_name, p.id AS patient_id,
                    req.full_name AS requested_by_name
             FROM test_requests tr
             JOIN lab_tests lt ON lt.id = tr.test_id
             JOIN patients p ON p.id = tr.patient_id
             JOIN users u ON u.id = p.user_id
             LEFT JOIN users req ON req.id = tr.requested_by
             ORDER BY tr.created_at DESC"
        )->fetchAll();
    }

    public function getRequestById(int $id): array|false {
        $stmt = $this->db->prepare(
            "SELECT tr.*, lt.name AS test_name, lt.code AS test_code, lt.category,
                    lt.normal_range AS test_normal_range, lt.unit AS test_unit,
                    u.full_name AS patient_name, p.id AS patient_id,
                    req.full_name AS requested_by_name
             FROM test_requests tr
             JOIN lab_tests lt ON lt.id = tr.test_id
             JOIN patients p ON p.id = tr.patient_id
             JOIN users u ON u.id = p.user_id
             LEFT JOIN users req ON req.id = tr.requested_by
             WHERE tr.id = :id LIMIT 1"
        );
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    public function createRequest(array $data): int {
        $stmt = $this->db->prepare(
            "INSERT INTO test_requests (patient_id, test_id, requested_by, request_date, priority, notes, status)
             VALUES (:pid, :tid, :req, :date, :priority, :notes, 'Pending')"
        );
        $stmt->execute([
            ':pid'      => $data['patient_id'],
            ':tid'      => $data['test_id'],
            ':req'      => $data['requested_by'] ?? null,
            ':date'     => $data['request_date'] ?? date('Y-m-d'),
            ':priority' => $data['priority']     ?? 'Routine',
            ':notes'    => $data['notes']        ?? null,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function updateRequestStatus(int $id, string $status, ?string $sampleDate = null): void {
        $stmt = $this->db->prepare(
            "UPDATE test_requests SET status=:status, sample_date=:sd WHERE id=:id"
        );
        $stmt->execute([':status' => $status, ':sd' => $sampleDate, ':id' => $id]);
    }

    public function countRequestsByStatus(int $patientId): array {
        $stmt = $this->db->prepare(
            "SELECT status, COUNT(*) AS total FROM test_requests WHERE patient_id = :pid GROUP BY status"
        );
        $stmt->execute([':pid' => $patientId]);
        return $stmt->fetchAll();
    }

    /* ── Test results ────────────────────────────────── */
    public function getResultByRequestId(int $requestId): array|false {
        $stmt = $this->db->prepare(
            "SELECT r.*, u.full_name AS performed_by_name, v.full_name AS verified_by_name
             FROM test_results r
             LEFT JOIN users u ON u.id = r.performed_by
             LEFT JOIN users v ON v.id = r.verified_by
             WHERE r.request_id = :rid LIMIT 1"
        );
        $stmt->execute([':rid' => $requestId]);
        return $stmt->fetch();
    }

    public function getReleasedResultsByPatient(int $patientId): array {
        $stmt = $this->db->prepare(
            "SELECT tr.*, lt.name AS test_name, lt.code AS test_code, lt.category,
                    res.result_value, res.unit, res.normal_range, res.interpretation,
                    res.remarks, res.result_date, res.released_at,
                    perf.full_name AS performed_by_name
             FROM test_requests tr
             JOIN lab_tests lt ON lt.id = tr.test_id
             JOIN test_results res ON res.request_id = tr.id
             LEFT JOIN users perf ON perf.id = res.performed_by
             WHERE tr.patient_id = :pid AND res.is_released = 1
             ORDER BY res.result_date DESC"
        );
        $stmt->execute([':pid' => $patientId]);
        return $stmt->fetchAll();
    }

    public function saveResult(array $data): void {
        $stmt = $this->db->prepare(
            "INSERT INTO test_results (request_id, result_value, unit, normal_range, interpretation, remarks, performed_by, result_date, is_released, released_at)
             VALUES (:rid, :val, :unit, :nr, :interp, :remarks, :perf, :rdate, :released, :rat)
             ON DUPLICATE KEY UPDATE
               result_value=VALUES(result_value), unit=VALUES(unit), normal_range=VALUES(normal_range),
               interpretation=VALUES(interpretation), remarks=VALUES(remarks),
               performed_by=VALUES(performed_by), result_date=VALUES(result_date),
               is_released=VALUES(is_released), released_at=VALUES(released_at)"
        );
        $isReleased = !empty($data['is_released']) ? 1 : 0;
        $stmt->execute([
            ':rid'      => $data['request_id'],
            ':val'      => $data['result_value'],
            ':unit'     => $data['unit']           ?? null,
            ':nr'       => $data['normal_range']   ?? null,
            ':interp'   => $data['interpretation'] ?? 'Normal',
            ':remarks'  => $data['remarks']        ?? null,
            ':perf'     => $data['performed_by']   ?? null,
            ':rdate'    => $data['result_date']    ?? date('Y-m-d H:i:s'),
            ':released' => $isReleased,
            ':rat'      => $isReleased ? date('Y-m-d H:i:s') : null,
        ]);
        if ($isReleased) {
            $this->updateRequestStatus($data['request_id'], 'Completed');
        }
    }

    /* ── Appointments ────────────────────────────────── */
    public function getAppointmentsByPatient(int $patientId): array {
        $stmt = $this->db->prepare(
            "SELECT a.*, u.full_name AS created_by_name
             FROM appointments a
             LEFT JOIN users u ON u.id = a.created_by
             WHERE a.patient_id = :pid
             ORDER BY a.appointment_date DESC, a.appointment_time DESC"
        );
        $stmt->execute([':pid' => $patientId]);
        return $stmt->fetchAll();
    }

    public function getAllAppointments(): array {
        return $this->db->query(
            "SELECT a.*, u.full_name AS patient_name, p.id AS patient_id,
                    cr.full_name AS created_by_name
             FROM appointments a
             JOIN patients p ON p.id = a.patient_id
             JOIN users u ON u.id = p.user_id
             LEFT JOIN users cr ON cr.id = a.created_by
             ORDER BY a.appointment_date ASC, a.appointment_time ASC"
        )->fetchAll();
    }

    public function createAppointment(array $data): int {
        $stmt = $this->db->prepare(
            "INSERT INTO appointments (patient_id, appointment_date, appointment_time, purpose, status, notes, created_by)
             VALUES (:pid, :date, :time, :purpose, 'Scheduled', :notes, :by)"
        );
        $stmt->execute([
            ':pid'     => $data['patient_id'],
            ':date'    => $data['appointment_date'],
            ':time'    => $data['appointment_time'],
            ':purpose' => $data['purpose'],
            ':notes'   => $data['notes'] ?? null,
            ':by'      => $data['created_by'] ?? null,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function updateAppointmentStatus(int $id, string $status): void {
        $stmt = $this->db->prepare("UPDATE appointments SET status=:s WHERE id=:id");
        $stmt->execute([':s' => $status, ':id' => $id]);
    }
}
