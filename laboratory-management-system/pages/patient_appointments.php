
<?php
require_once __DIR__ . '/../includes/auth_check.php';
$auth = new AuthController();
$auth->requireRole('Patient');

require_once __DIR__ . '/../models/Patient.php';
$patientModel = new Patient();

$userId  = (int)$_SESSION['user_id'];
$patient = $patientModel->getByUserId($userId);
if (!$patient) { $patientModel->createOrUpdate($userId, []); $patient = $patientModel->getByUserId($userId); }
if (!$patient) { die('<p style="font-family:sans-serif;padding:2rem;color:red">Error: Could not load patient profile. Please contact the administrator.</p>'); }
$patientId = (int)$patient['id'];

$message = ''; $msgType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $date    = $_POST['appointment_date'] ?? '';
    $time    = $_POST['appointment_time'] ?? '';
    $purpose = trim($_POST['purpose'] ?? '');
    if (!$date || !$time || !$purpose) {
        $message = 'Date, time and purpose are required.'; $msgType = 'danger';
    } elseif ($date < date('Y-m-d')) {
        $message = 'Appointment date cannot be in the past.'; $msgType = 'danger';
    } else {
        $patientModel->createAppointment([
            'patient_id'       => $patientId,
            'appointment_date' => $date,
            'appointment_time' => $time,
            'purpose'          => $purpose,
            'notes'            => $_POST['notes'] ?? null,
            'created_by'       => $userId,
        ]);
        $message = 'Appointment booked successfully. Lab staff will confirm your appointment.';
    }
}

$appointments = $patientModel->getAppointmentsByPatient($patientId);
$pageTitle    = 'My Appointments';

$statusBadge = fn($s) => match($s) {
    'Scheduled'  => '<span class="badge badge-info">Scheduled</span>',
    'Completed'  => '<span class="badge badge-success">Completed</span>',
    'Cancelled'  => '<span class="badge badge-danger">Cancelled</span>',
    'No Show'    => '<span class="badge badge-secondary">No Show</span>',
    default      => '<span class="badge badge-secondary">'.htmlspecialchars($s,ENT_QUOTES,'UTF-8').'</span>',
};
?>
<?php require_once __DIR__ . '/../includes/header.php'; ?>

<div class="page-header">
    <h1><i class="fas fa-calendar-alt"></i> My Appointments</h1>
    <a href="<?= BASE_URL ?>/pages/patient_dashboard.php" class="btn btn-secondary">
        <i class="fas fa-arrow-left"></i> Dashboard
    </a>
</div>

<?php if ($message): ?>
<div class="alert alert-<?= $msgType ?>" data-auto-dismiss>
    <i class="fas fa-<?= $msgType==='success'?'check-circle':'exclamation-circle' ?>"></i>
    <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
</div>
<?php endif; ?>

<div style="display:grid;grid-template-columns:380px 1fr;gap:1.25rem;align-items:start">

    <!-- Book Appointment -->
    <div class="card">
        <div class="card-header">
            <h2><i class="fas fa-calendar-plus"></i> Book Appointment</h2>
        </div>
        <form method="POST">
            <?= csrf_field() ?>
            <div class="form-group" style="margin-bottom:.85rem">
                <label>Purpose <span class="req">*</span></label>
                <select name="purpose" required>
                    <option value="">— Select purpose —</option>
                    <option value="Sample Collection">Sample Collection</option>
                    <option value="Result Collection">Result Collection</option>
                    <option value="Follow-up Consultation">Follow-up Consultation</option>
                    <option value="Test Inquiry">Test Inquiry</option>
                    <option value="Other">Other</option>
                </select>
            </div>
            <div class="form-group" style="margin-bottom:.85rem">
                <label>Preferred Date <span class="req">*</span></label>
                <input type="date" name="appointment_date" required min="<?= date('Y-m-d') ?>">
            </div>
            <div class="form-group" style="margin-bottom:.85rem">
                <label>Preferred Time <span class="req">*</span></label>
                <input type="time" name="appointment_time" required min="08:00" max="17:00">
                <small style="color:var(--muted);font-size:.75rem">Lab hours: 8:00 AM – 5:00 PM</small>
            </div>
            <div class="form-group" style="margin-bottom:.85rem">
                <label>Notes</label>
                <textarea name="notes" placeholder="Any special requests or information..." style="min-height:70px"></textarea>
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center">
                <i class="fas fa-calendar-check"></i> Book Appointment
            </button>
        </form>
        <div style="margin-top:1rem;padding:.75rem;background:#f0fdf4;border:1px solid #bbf7d0;border-radius:8px;font-size:.8rem;color:#15803d">
            <i class="fas fa-info-circle"></i>
            Appointments are subject to lab availability. Staff will confirm or reschedule if needed.
        </div>
    </div>

    <!-- Appointments List -->
    <div class="card">
        <div class="card-header">
            <h2><i class="fas fa-list"></i> My Appointments</h2>
            <span style="color:var(--muted);font-size:.82rem"><?= count($appointments) ?> total</span>
        </div>
        <?php if (empty($appointments)): ?>
            <div class="empty-state"><i class="fas fa-calendar-alt"></i><p>No appointments booked yet.</p></div>
        <?php else: ?>
        <div class="table-responsive">
            <table>
                <thead><tr><th>Date</th><th>Time</th><th>Purpose</th><th>Status</th><th>Notes</th></tr></thead>
                <tbody>
                <?php foreach ($appointments as $a): ?>
                <tr>
                    <td>
                        <strong><?= date('M j, Y', strtotime($a['appointment_date'])) ?></strong>
                        <?php if ($a['appointment_date'] === date('Y-m-d')): ?>
                        <span class="badge badge-warning" style="font-size:.65rem">Today</span>
                        <?php endif; ?>
                    </td>
                    <td><?= date('g:i A', strtotime($a['appointment_time'])) ?></td>
                    <td><?= htmlspecialchars($a['purpose'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= $statusBadge($a['status']) ?></td>
                    <td style="font-size:.8rem;color:var(--muted)">
                        <?= htmlspecialchars(mb_strimwidth($a['notes'] ?? '', 0, 50, '…'), ENT_QUOTES, 'UTF-8') ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>

</div>

<style>.req{color:var(--danger)}</style>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
