<?php
/**
 * Doctor — Order Lab Test for a Patient
 * Accessible by: Doctor, Admin
 */
require_once __DIR__ . '/../includes/auth_check.php';
$auth = new AuthController();
$auth->requireRole('Doctor', 'Admin');

require_once __DIR__ . '/../models/Patient.php';
require_once __DIR__ . '/../models/AuditLog.php';

$patientModel = new Patient();
$auditModel   = new AuditLog();
$db           = getDB();
$userId       = (int)$_SESSION['user_id'];

$message = '';
$msgType = 'success';

/* ── POST: submit lab order ─────────────────────────────────────────── */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $patientUserId = (int)($_POST['patient_user_id'] ?? 0);
    $testId        = (int)($_POST['test_id']         ?? 0);
    $priority      = $_POST['priority']              ?? 'Routine';
    $notes         = trim($_POST['notes']            ?? '');

    if (!$patientUserId || !$testId) {
        $message = 'Please select both a patient and a test.';
        $msgType = 'danger';
    } else {
        // Get patient record
        $patient = $patientModel->getByUserId($patientUserId);
        if (!$patient) {
            // Auto-create patient profile if missing
            $patientModel->createOrUpdate($patientUserId, []);
            $patient = $patientModel->getByUserId($patientUserId);
        }

        $testExists = $patientModel->getTestById($testId);
        if (!$patient || !$testExists) {
            $message = 'Invalid patient or test selected.';
            $msgType = 'danger';
        } else {
            $requestId = $patientModel->createRequest([
                'patient_id'   => (int)$patient['id'],
                'test_id'      => $testId,
                'requested_by' => $userId,
                'request_date' => date('Y-m-d'),
                'priority'     => in_array($priority, ['Routine','Urgent','STAT']) ? $priority : 'Routine',
                'notes'        => $notes ?: null,
            ]);
            $auditModel->log('create', 'test_requests', $requestId,
                'Doctor ordered test: ' . $testExists['name'] . ' for patient: ' . $patient['full_name']);
            $message = 'Lab test <strong>' . htmlspecialchars($testExists['name'], ENT_QUOTES, 'UTF-8')
                     . '</strong> ordered for <strong>' . htmlspecialchars($patient['full_name'], ENT_QUOTES, 'UTF-8')
                     . '</strong> successfully.';
        }
    }
}

/* ── Data ──────────────────────────────────────────────────────────── */
// Pre-selected patient from GET param (e.g. from doctor_patients.php)
$preselectedPatientId = (int)($_GET['patient_id'] ?? 0);

// All patients (users with role = Patient)
$allPatients = $db->query(
    "SELECT u.id AS user_id, u.full_name, u.username, u.email,
            p.id AS patient_id, p.date_of_birth, p.gender, p.blood_group, p.phone
     FROM users u
     LEFT JOIN patients p ON p.user_id = u.id
     WHERE LOWER(u.role) = 'patient'
     ORDER BY u.full_name ASC"
)->fetchAll();

$allTests = $patientModel->getAllTests();
$testsByCategory = [];
foreach ($allTests as $t) {
    $testsByCategory[$t['category']][] = $t;
}
ksort($testsByCategory);

// Recent orders by this doctor
$recentStmt = $db->prepare(
    "SELECT tr.id, tr.request_date, tr.priority, tr.status,
            lt.name AS test_name, lt.code AS test_code,
            u.full_name AS patient_name
     FROM test_requests tr
     JOIN lab_tests lt ON lt.id = tr.test_id
     JOIN patients p   ON p.id  = tr.patient_id
     JOIN users u      ON u.id  = p.user_id
     WHERE tr.requested_by = :uid
     ORDER BY tr.created_at DESC
     LIMIT 10"
);
$recentStmt->execute([':uid' => $userId]);
$recentOrders = $recentStmt->fetchAll();

$pageTitle = 'Order Lab Test';
?>
<?php require_once __DIR__ . '/../includes/header.php'; ?>

<div class="page-header">
    <h1><i class="fas fa-flask"></i> Order Lab Test</h1>
    <a href="<?= BASE_URL ?>/pages/doctor_dashboard.php" class="btn btn-secondary">
        <i class="fas fa-arrow-left"></i> Dashboard
    </a>
</div>

<?php if ($message): ?>
<div class="alert alert-<?= $msgType ?>" data-auto-dismiss>
    <i class="fas fa-<?= $msgType === 'success' ? 'check-circle' : 'exclamation-circle' ?>"></i>
    <span><?= $message ?></span>
</div>
<?php endif; ?>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:1.25rem;align-items:start">

    <!-- ── Order Form ─────────────────────────────────────────────── -->
    <div class="card">
        <div class="card-header">
            <h2><i class="fas fa-plus-circle"></i> New Lab Order</h2>
        </div>

        <form method="POST" id="orderForm">
            <?= csrf_field() ?>

            <!-- Patient Selection -->
            <div class="form-group" style="margin-bottom:1rem">
                <label>Select Patient <span style="color:var(--danger)">*</span></label>
                <select name="patient_user_id" id="patientSelect" required onchange="showPatientInfo(this)">
                    <option value="">— Choose a patient —</option>
                    <?php foreach ($allPatients as $p): ?>
                    <option value="<?= (int)$p['user_id'] ?>"
                        <?= ($preselectedPatientId && $preselectedPatientId === (int)$p['user_id']) ? 'selected' : '' ?>
                        data-name="<?= htmlspecialchars($p['full_name'], ENT_QUOTES, 'UTF-8') ?>"
                        data-dob="<?= htmlspecialchars($p['date_of_birth'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        data-gender="<?= htmlspecialchars($p['gender'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        data-blood="<?= htmlspecialchars($p['blood_group'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        data-phone="<?= htmlspecialchars($p['phone'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                        <?= htmlspecialchars($p['full_name'], ENT_QUOTES, 'UTF-8') ?>
                        (<?= htmlspecialchars($p['username'], ENT_QUOTES, 'UTF-8') ?>)
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Patient Info Preview -->
            <div id="patientInfoBox" style="display:none;background:#f0fdf4;border:1px solid #bbf7d0;border-radius:8px;padding:.9rem 1rem;margin-bottom:1rem;font-size:.85rem">
                <div style="font-weight:600;color:#15803d;margin-bottom:.5rem">
                    <i class="fas fa-user-injured"></i> Patient Information
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:.4rem;color:#166534">
                    <span id="piGender"></span>
                    <span id="piDob"></span>
                    <span id="piBlood"></span>
                    <span id="piPhone"></span>
                </div>
            </div>

            <!-- Test Selection -->
            <div class="form-group" style="margin-bottom:1rem">
                <label>Select Test <span style="color:var(--danger)">*</span></label>
                <select name="test_id" id="testSelect" required onchange="showTestInfo(this)">
                    <option value="">— Choose a test —</option>
                    <?php foreach ($testsByCategory as $cat => $tests): ?>
                    <optgroup label="<?= htmlspecialchars($cat, ENT_QUOTES, 'UTF-8') ?>">
                        <?php foreach ($tests as $t): ?>
                        <option value="<?= (int)$t['id'] ?>"
                            data-desc="<?= htmlspecialchars($t['description']   ?? '', ENT_QUOTES, 'UTF-8') ?>"
                            data-turn="<?= htmlspecialchars($t['turnaround']    ?? '', ENT_QUOTES, 'UTF-8') ?>"
                            data-range="<?= htmlspecialchars($t['normal_range'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                            data-unit="<?= htmlspecialchars($t['unit']          ?? '', ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars($t['name'], ENT_QUOTES, 'UTF-8') ?>
                            (<?= htmlspecialchars($t['code'] ?? '', ENT_QUOTES, 'UTF-8') ?>)
                        </option>
                        <?php endforeach; ?>
                    </optgroup>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Test Info Preview -->
            <div id="testInfoBox" style="display:none;background:#f0f9ff;border:1px solid #bae6fd;border-radius:8px;padding:.9rem 1rem;margin-bottom:1rem;font-size:.85rem;color:#0c4a6e">
                <p id="tiDesc" style="color:#0369a1;margin:0 0 .5rem;font-weight:500"></p>
                <div style="display:flex;gap:1.25rem;flex-wrap:wrap">
                    <span id="tiTurn"  style="display:none"><i class="fas fa-clock"></i> <span></span></span>
                    <span id="tiRange" style="display:none"><i class="fas fa-ruler-horizontal"></i> Normal: <span></span></span>
                    <span id="tiUnit"  style="display:none"><i class="fas fa-vial"></i> Unit: <span></span></span>
                </div>
            </div>

            <div class="form-group" style="margin-bottom:1rem">
                <label>Priority</label>
                <select name="priority">
                    <option value="Routine">Routine — standard processing</option>
                    <option value="Urgent">Urgent — same day</option>
                    <option value="STAT">STAT — emergency, immediate</option>
                </select>
            </div>

            <div class="form-group" style="margin-bottom:1.25rem">
                <label>Clinical Notes <span style="color:var(--muted);font-weight:400;font-size:.8rem">(optional)</span></label>
                <textarea name="notes" rows="3"
                    placeholder="Reason for test, symptoms, current medications, relevant history..."></textarea>
            </div>

            <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center">
                <i class="fas fa-paper-plane"></i> Submit Lab Order
            </button>
        </form>
    </div>

    <!-- ── Recent Orders ──────────────────────────────────────────── -->
    <div class="card">
        <div class="card-header">
            <h2><i class="fas fa-list-alt"></i> My Recent Orders</h2>
            <a href="<?= BASE_URL ?>/pages/doctor_results.php" class="btn btn-sm btn-secondary">All Results</a>
        </div>

        <?php if (empty($recentOrders)): ?>
            <div class="empty-state">
                <i class="fas fa-flask"></i>
                <p>No orders yet. Use the form to order your first test.</p>
            </div>
        <?php else: ?>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Patient</th>
                        <th>Test</th>
                        <th>Priority</th>
                        <th>Date</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                $pc = ['Routine'=>'badge-secondary','Urgent'=>'badge-warning','STAT'=>'badge-danger'];
                $sc = ['Pending'=>'badge-warning','Sample Collected'=>'badge-info','Processing'=>'badge-info','Completed'=>'badge-success','Cancelled'=>'badge-danger'];
                foreach ($recentOrders as $r):
                ?>
                <tr>
                    <td><strong><?= htmlspecialchars($r['patient_name'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                    <td>
                        <?= htmlspecialchars($r['test_name'], ENT_QUOTES, 'UTF-8') ?>
                        <code style="font-size:.7rem;background:#f1f5f9;padding:.1rem .3rem;border-radius:3px;margin-left:.3rem">
                            <?= htmlspecialchars($r['test_code'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                        </code>
                    </td>
                    <td><span class="badge <?= $pc[$r['priority']] ?? 'badge-secondary' ?>"><?= $r['priority'] ?></span></td>
                    <td style="font-size:.82rem;color:var(--muted)"><?= date('M j, Y', strtotime($r['request_date'])) ?></td>
                    <td><span class="badge <?= $sc[$r['status']] ?? 'badge-secondary' ?>"><?= $r['status'] ?></span></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>

</div>

<script>
function showPatientInfo(sel) {
    const opt = sel.options[sel.selectedIndex];
    const box = document.getElementById('patientInfoBox');
    if (!sel.value) { box.style.display = 'none'; return; }

    const gender = opt.dataset.gender;
    const dob    = opt.dataset.dob;
    const blood  = opt.dataset.blood;
    const phone  = opt.dataset.phone;

    document.getElementById('piGender').innerHTML = gender ? '<i class="fas fa-venus-mars"></i> ' + gender : '';
    document.getElementById('piDob').innerHTML    = dob    ? '<i class="fas fa-birthday-cake"></i> ' + dob : '';
    document.getElementById('piBlood').innerHTML  = blood  ? '<i class="fas fa-tint"></i> Blood: ' + blood : '';
    document.getElementById('piPhone').innerHTML  = phone  ? '<i class="fas fa-phone"></i> ' + phone : '';

    box.style.display = (gender || dob || blood || phone) ? 'block' : 'none';
}

function showTestInfo(sel) {
    const opt = sel.options[sel.selectedIndex];
    const box = document.getElementById('testInfoBox');
    if (!sel.value) { box.style.display = 'none'; return; }

    const desc  = opt.dataset.desc  || '';
    const turn  = opt.dataset.turn  || '';
    const range = opt.dataset.range || '';
    const unit  = opt.dataset.unit  || '';

    document.getElementById('tiDesc').textContent = desc;
    document.getElementById('tiDesc').style.display = desc ? '' : 'none';
    setInfo('tiTurn',  turn,  turn);
    setInfo('tiRange', range, range);
    setInfo('tiUnit',  unit,  unit);

    box.style.display = (desc || turn || range || unit) ? 'block' : 'none';
}

function setInfo(id, condition, text) {
    const el = document.getElementById(id);
    if (condition) { el.querySelector('span').textContent = text; el.style.display = ''; }
    else { el.style.display = 'none'; }
}

// Auto-show patient info if pre-selected via GET param
document.addEventListener('DOMContentLoaded', function() {
    const sel = document.getElementById('patientSelect');
    if (sel && sel.value) showPatientInfo(sel);
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
