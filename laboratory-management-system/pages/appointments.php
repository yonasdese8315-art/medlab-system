<?php
/**
 * Appointments Management
 * Accessible by: Admin, Technician, Doctor
 */
require_once __DIR__ . '/../includes/auth_check.php';
$auth = new AuthController();
$auth->requireRole('Admin', 'Technician', 'Doctor');

require_once __DIR__ . '/../models/Patient.php';
require_once __DIR__ . '/../models/AuditLog.php';

$patientModel = new Patient();
$auditModel   = new AuditLog();
$userRole     = $_SESSION['user_role'] ?? '';

$message = '';
$msgType = 'success';

/* ── POST actions ─────────────────────────────────────────────────────── */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';
    $id     = (int)($_POST['id'] ?? 0);

    if ($action === 'update_status' && $id) {
        $newStatus = $_POST['status'] ?? '';
        $valid     = ['Scheduled', 'Confirmed', 'Completed', 'Cancelled', 'No Show'];
        if (!in_array($newStatus, $valid, true)) {
            $message = 'Invalid status.';
            $msgType = 'danger';
        } else {
            $patientModel->updateAppointmentStatus($id, $newStatus);
            $auditModel->log('update', 'appointments', $id, "Appointment #{$id} status → {$newStatus}");
            $message = "Appointment #<strong>{$id}</strong> marked as <strong>{$newStatus}</strong>.";
        }
    }

    if ($action === 'create' && in_array($userRole, ['Admin','Doctor'], true)) {
        $patientUserId = (int)($_POST['patient_user_id'] ?? 0);
        $date          = $_POST['appointment_date'] ?? '';
        $time          = $_POST['appointment_time'] ?? '';
        $purpose       = trim($_POST['purpose'] ?? '');
        $notes         = trim($_POST['notes'] ?? '');

        if (!$patientUserId || !$date || !$time || !$purpose) {
            $message = 'Patient, date, time and purpose are required.';
            $msgType = 'danger';
        } else {
            $patient = $patientModel->getByUserId($patientUserId);
            if (!$patient) {
                $patientModel->createOrUpdate($patientUserId, []);
                $patient = $patientModel->getByUserId($patientUserId);
            }
            if ($patient) {
                $patientModel->createAppointment([
                    'patient_id'       => (int)$patient['id'],
                    'appointment_date' => $date,
                    'appointment_time' => $time,
                    'purpose'          => $purpose,
                    'notes'            => $notes ?: null,
                    'created_by'       => (int)$_SESSION['user_id'],
                ]);
                $auditModel->log('create', 'appointments', null, "Appointment created for patient ID {$patient['id']}");
                $message = 'Appointment created successfully.';
            } else {
                $message = 'Patient not found.';
                $msgType = 'danger';
            }
        }
    }
}

/* ── Filter ───────────────────────────────────────────────────────────── */
$filterStatus = $_GET['status'] ?? '';
$all          = $patientModel->getAllAppointments();

if ($filterStatus) {
    $all = array_values(array_filter($all, fn($a) => $a['status'] === $filterStatus));
}

/* ── Counts ───────────────────────────────────────────────────────────── */
$allRaw = $patientModel->getAllAppointments();
$counts = ['Scheduled'=>0,'Confirmed'=>0,'Completed'=>0,'Cancelled'=>0,'No Show'=>0];
foreach ($allRaw as $a) {
    if (isset($counts[$a['status']])) $counts[$a['status']]++;
}

/* ── Today's appointments ─────────────────────────────────────────────── */
$today = array_filter($allRaw, fn($a) =>
    $a['appointment_date'] === date('Y-m-d') &&
    in_array($a['status'], ['Scheduled','Confirmed'])
);

/* ── Patients list for create form ───────────────────────────────────── */
$db = getDB();
$allPatients = [];
if (in_array($userRole, ['Admin','Doctor'], true)) {
    $allPatients = $db->query(
        "SELECT u.id, u.full_name, u.username
         FROM users u WHERE LOWER(u.role) = 'patient' ORDER BY u.full_name ASC"
    )->fetchAll();
}

$pageTitle = 'Appointments';

function apptBadge(string $s): string {
    $map = [
        'Scheduled' => 'badge-info',
        'Confirmed' => 'badge-success',
        'Completed' => 'badge-secondary',
        'Cancelled' => 'badge-danger',
        'No Show'   => 'badge-warning',
    ];
    return '<span class="badge '.($map[$s]??'badge-secondary').'">'.htmlspecialchars($s,ENT_QUOTES,'UTF-8').'</span>';
}
?>
<?php require_once __DIR__ . '/../includes/header.php'; ?>

<div class="page-header">
    <h1><i class="fas fa-calendar-check"></i> Appointments</h1>
    <?php if (in_array($userRole, ['Admin','Doctor'], true)): ?>
    <button class="btn btn-primary" onclick="toggleSection('createForm')">
        <i class="fas fa-plus"></i> New Appointment
    </button>
    <?php endif; ?>
</div>

<?php if ($message): ?>
<div class="alert alert-<?= $msgType ?>" data-auto-dismiss>
    <i class="fas fa-<?= $msgType==='success'?'check-circle':'exclamation-circle' ?>"></i>
    <span><?= $message ?></span>
</div>
<?php endif; ?>

<!-- Create Appointment Form (Admin/Doctor only) -->
<?php if (in_array($userRole, ['Admin','Doctor'], true)): ?>
<div id="createForm" class="card" style="display:none;margin-bottom:1.25rem">
    <div class="card-header">
        <h2><i class="fas fa-calendar-plus"></i> Create Appointment</h2>
        <button class="btn btn-sm btn-secondary" onclick="toggleSection('createForm')">
            <i class="fas fa-times"></i> Cancel
        </button>
    </div>
    <form method="POST">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create">
        <div class="form-grid">
            <div class="form-group">
                <label>Patient <span class="req">*</span></label>
                <select name="patient_user_id" required>
                    <option value="">— Select patient —</option>
                    <?php foreach ($allPatients as $p): ?>
                    <option value="<?= (int)$p['id'] ?>">
                        <?= htmlspecialchars($p['full_name'], ENT_QUOTES, 'UTF-8') ?>
                        (<?= htmlspecialchars($p['username'], ENT_QUOTES, 'UTF-8') ?>)
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Purpose <span class="req">*</span></label>
                <select name="purpose" required>
                    <option value="">— Select purpose —</option>
                    <option value="Sample Collection">Sample Collection</option>
                    <option value="Result Collection">Result Collection</option>
                    <option value="Follow-up Consultation">Follow-up Consultation</option>
                    <option value="Lab Test Review">Lab Test Review</option>
                    <option value="Test Inquiry">Test Inquiry</option>
                    <option value="Other">Other</option>
                </select>
            </div>
            <div class="form-group">
                <label>Date <span class="req">*</span></label>
                <input type="date" name="appointment_date" required min="<?= date('Y-m-d') ?>">
            </div>
            <div class="form-group">
                <label>Time <span class="req">*</span></label>
                <input type="time" name="appointment_time" required min="08:00" max="17:00">
                <small style="color:var(--muted);font-size:.75rem">Lab hours: 8:00 AM – 5:00 PM</small>
            </div>
            <div class="form-group form-full">
                <label>Notes</label>
                <textarea name="notes" placeholder="Additional notes or instructions..." style="min-height:60px"></textarea>
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Create Appointment</button>
            <button type="button" class="btn btn-secondary" onclick="toggleSection('createForm')">Cancel</button>
        </div>
    </form>
</div>
<?php endif; ?>

<!-- Stat Cards -->
<div class="stats-grid" style="grid-template-columns:repeat(auto-fit,minmax(150px,1fr));margin-bottom:1.5rem">
    <?php
    $statDef = [
        'Scheduled' => ['blue',   'fa-calendar-alt'],
        'Confirmed' => ['green',  'fa-calendar-check'],
        'Completed' => ['orange', 'fa-check-circle'],
        'Cancelled' => ['red',    'fa-times-circle'],
        'No Show'   => ['orange', 'fa-user-times'],
    ];
    foreach ($statDef as $status => [$color, $icon]):
    ?>
    <a href="?status=<?= urlencode($status) ?>" style="text-decoration:none">
        <div class="stat-card <?= $color ?>" style="cursor:pointer;<?= $filterStatus===$status?'border-width:3px':''; ?>">
            <div class="stat-icon"><i class="fas <?= $icon ?>"></i></div>
            <div class="stat-info">
                <div class="stat-value"><?= $counts[$status] ?></div>
                <div class="stat-label"><?= $status ?></div>
            </div>
        </div>
    </a>
    <?php endforeach; ?>
</div>

<!-- Today's Appointments Alert -->
<?php if (!empty($today) && !$filterStatus): ?>
<div class="alert alert-info" style="margin-bottom:1.25rem">
    <i class="fas fa-calendar-day"></i>
    <strong><?= count($today) ?> appointment(s) scheduled for today</strong>
    — <?= date('l, F j, Y') ?>
</div>
<?php endif; ?>

<!-- Filter bar -->
<div class="filter-bar">
    <input type="text" id="tableSearch" placeholder="&#xf002; Search patient, purpose...">
    <?php if ($filterStatus): ?>
    <a href="appointments.php" class="btn btn-secondary btn-sm">
        <i class="fas fa-times"></i> Clear Filter
    </a>
    <?php endif; ?>
</div>

<div class="card">
    <div class="card-header">
        <h2><i class="fas fa-list"></i>
            <?= $filterStatus ? htmlspecialchars($filterStatus, ENT_QUOTES, 'UTF-8') . ' Appointments' : 'All Appointments' ?>
        </h2>
        <span style="color:var(--muted);font-size:.85rem"><?= count($all) ?> record(s)</span>
    </div>

    <?php if (empty($all)): ?>
        <div class="empty-state">
            <i class="fas fa-calendar-alt"></i>
            <p>No appointments found<?= $filterStatus ? ' with status "'.htmlspecialchars($filterStatus,ENT_QUOTES,'UTF-8').'"' : '' ?>.</p>
        </div>
    <?php else: ?>
    <div class="table-responsive">
        <table id="apptTable">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Patient</th>
                    <th>Date</th>
                    <th>Time</th>
                    <th>Purpose</th>
                    <th>Status</th>
                    <th>Booked By</th>
                    <th>Notes</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($all as $i => $a): ?>
                <tr>
                    <td style="color:var(--muted);font-size:.8rem"><?= $i + 1 ?></td>
                    <td><strong><?= htmlspecialchars($a['patient_name'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                    <td>
                        <strong><?= date('M j, Y', strtotime($a['appointment_date'])) ?></strong>
                        <?php if ($a['appointment_date'] === date('Y-m-d')): ?>
                            <span class="badge badge-warning" style="font-size:.65rem;margin-left:.3rem">Today</span>
                        <?php elseif ($a['appointment_date'] < date('Y-m-d') && in_array($a['status'],['Scheduled','Confirmed'])): ?>
                            <span class="badge badge-danger" style="font-size:.65rem;margin-left:.3rem">Overdue</span>
                        <?php endif; ?>
                    </td>
                    <td><?= date('g:i A', strtotime($a['appointment_time'])) ?></td>
                    <td><?= htmlspecialchars($a['purpose'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= apptBadge($a['status']) ?></td>
                    <td style="font-size:.82rem;color:var(--muted)">
                        <?= htmlspecialchars($a['created_by_name'] ?? '—', ENT_QUOTES, 'UTF-8') ?>
                    </td>
                    <td style="font-size:.8rem;color:var(--muted);max-width:140px;white-space:normal">
                        <?= htmlspecialchars(mb_strimwidth($a['notes']??'', 0, 55, '…'), ENT_QUOTES, 'UTF-8') ?>
                    </td>
                    <td style="white-space:nowrap">
                        <?php if (in_array($a['status'], ['Scheduled','Confirmed'])): ?>
                        <form method="POST" style="display:inline-flex;gap:.3rem;flex-wrap:wrap">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="update_status">
                            <input type="hidden" name="id" value="<?= $a['id'] ?>">
                            <?php if ($a['status'] === 'Scheduled'): ?>
                            <button type="submit" name="status" value="Confirmed"
                                    class="btn btn-sm btn-success btn-icon" title="Confirm">
                                <i class="fas fa-check-double"></i>
                            </button>
                            <?php endif; ?>
                            <button type="submit" name="status" value="Completed"
                                    class="btn btn-sm btn-primary btn-icon" title="Mark Completed">
                                <i class="fas fa-check"></i>
                            </button>
                            <button type="submit" name="status" value="No Show"
                                    class="btn btn-sm btn-secondary btn-icon" title="No Show"
                                    data-confirm="Mark this patient as No Show?">
                                <i class="fas fa-user-times"></i>
                            </button>
                            <button type="submit" name="status" value="Cancelled"
                                    class="btn btn-sm btn-danger btn-icon" title="Cancel"
                                    data-confirm="Cancel this appointment?">
                                <i class="fas fa-times"></i>
                            </button>
                        </form>
                        <?php else: ?>
                            <span style="color:var(--muted);font-size:.8rem">—</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<script>
function toggleSection(id) {
    const el = document.getElementById(id);
    el.style.display = el.style.display === 'none' ? 'block' : 'none';
}
</script>
<style>.req{color:var(--danger)}</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
