<?php
/**
 * Doctor — View All Patients
 * Accessible by: Doctor, Admin
 */
require_once __DIR__ . '/../includes/auth_check.php';
$auth = new AuthController();
$auth->requireRole('Doctor', 'Admin');

require_once __DIR__ . '/../models/Patient.php';

$patientModel = new Patient();
$db           = getDB();
$userId       = (int)$_SESSION['user_id'];

/* ── Fetch all patients with their test summary ─────────────────── */
$patients = $db->query(
    "SELECT u.id AS user_id, u.full_name, u.username, u.email, u.created_at AS registered_at,
            p.id AS patient_id, p.date_of_birth, p.gender, p.blood_group, p.phone, p.medical_notes,
            COUNT(tr.id) AS total_tests,
            SUM(CASE WHEN tr.status = 'Completed' THEN 1 ELSE 0 END) AS completed_tests,
            SUM(CASE WHEN tr.status = 'Pending'   THEN 1 ELSE 0 END) AS pending_tests
     FROM users u
     LEFT JOIN patients p  ON p.user_id = u.id
     LEFT JOIN test_requests tr ON tr.patient_id = p.id
     WHERE LOWER(u.role) = 'patient'
     GROUP BY u.id, u.full_name, u.username, u.email, u.created_at,
              p.id, p.date_of_birth, p.gender, p.blood_group, p.phone, p.medical_notes
     ORDER BY u.full_name ASC"
)->fetchAll();

$pageTitle = 'All Patients';
?>
<?php require_once __DIR__ . '/../includes/header.php'; ?>

<div class="page-header">
    <h1><i class="fas fa-user-injured"></i> All Patients</h1>
    <a href="<?= BASE_URL ?>/pages/doctor_order_test.php" class="btn btn-primary">
        <i class="fas fa-flask"></i> Order Lab Test
    </a>
</div>

<!-- Search -->
<div class="filter-bar">
    <input type="text" id="patientSearch" placeholder="&#xf002; Search by name, username, email..."
           style="flex:1;min-width:220px">
</div>

<div class="card">
    <div class="card-header">
        <h2><i class="fas fa-users"></i> Registered Patients</h2>
        <span style="color:var(--muted);font-size:.85rem"><?= count($patients) ?> patient(s)</span>
    </div>

    <?php if (empty($patients)): ?>
        <div class="empty-state">
            <i class="fas fa-user-injured"></i>
            <p>No patients registered yet.</p>
        </div>
    <?php else: ?>
    <div class="table-responsive">
        <table id="patientsTable">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Full Name</th>
                    <th>Gender</th>
                    <th>Date of Birth</th>
                    <th>Blood Group</th>
                    <th>Phone</th>
                    <th>Total Tests</th>
                    <th>Pending</th>
                    <th>Completed</th>
                    <th>Registered</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($patients as $i => $p): ?>
                <tr>
                    <td style="color:var(--muted);font-size:.8rem"><?= $i + 1 ?></td>
                    <td>
                        <div style="display:flex;align-items:center;gap:.6rem">
                            <div style="width:34px;height:34px;border-radius:50%;background:#ede9fe;color:#6d28d9;
                                        display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.85rem;flex-shrink:0">
                                <?= strtoupper(substr($p['full_name'], 0, 1)) ?>
                            </div>
                            <div>
                                <strong><?= htmlspecialchars($p['full_name'], ENT_QUOTES, 'UTF-8') ?></strong>
                                <div style="font-size:.75rem;color:var(--muted)">@<?= htmlspecialchars($p['username'], ENT_QUOTES, 'UTF-8') ?></div>
                            </div>
                        </div>
                    </td>
                    <td>
                        <?php if (!empty($p['gender'])): ?>
                            <span class="badge <?= $p['gender'] === 'Male' ? 'badge-info' : 'badge-warning' ?>">
                                <i class="fas fa-<?= $p['gender'] === 'Male' ? 'mars' : 'venus' ?>"></i>
                                <?= $p['gender'] ?>
                            </span>
                        <?php else: ?>
                            <span style="color:var(--muted)">—</span>
                        <?php endif; ?>
                    </td>
                    <td style="font-size:.82rem">
                        <?= !empty($p['date_of_birth']) ? date('M j, Y', strtotime($p['date_of_birth'])) : '—' ?>
                    </td>
                    <td>
                        <?php if (!empty($p['blood_group'])): ?>
                            <span class="badge badge-danger"><?= htmlspecialchars($p['blood_group'], ENT_QUOTES, 'UTF-8') ?></span>
                        <?php else: ?>
                            <span style="color:var(--muted)">—</span>
                        <?php endif; ?>
                    </td>
                    <td style="font-size:.82rem"><?= htmlspecialchars($p['phone'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                    <td style="text-align:center"><strong><?= (int)$p['total_tests'] ?></strong></td>
                    <td style="text-align:center">
                        <?php if ((int)$p['pending_tests'] > 0): ?>
                            <span class="badge badge-warning"><?= (int)$p['pending_tests'] ?></span>
                        <?php else: ?>
                            <span style="color:var(--muted)">0</span>
                        <?php endif; ?>
                    </td>
                    <td style="text-align:center">
                        <?php if ((int)$p['completed_tests'] > 0): ?>
                            <span class="badge badge-success"><?= (int)$p['completed_tests'] ?></span>
                        <?php else: ?>
                            <span style="color:var(--muted)">0</span>
                        <?php endif; ?>
                    </td>
                    <td style="font-size:.82rem;color:var(--muted)">
                        <?= date('M j, Y', strtotime($p['registered_at'])) ?>
                    </td>
                    <td>
                        <a href="<?= BASE_URL ?>/pages/doctor_order_test.php?patient_id=<?= (int)$p['user_id'] ?>"
                           class="btn btn-sm btn-primary btn-icon" title="Order test for this patient">
                            <i class="fas fa-flask"></i>
                        </a>
                    </td>
                </tr>
                <?php if (!empty($p['medical_notes'])): ?>
                <tr style="background:#fffbeb">
                    <td colspan="11" style="font-size:.8rem;color:#92400e;padding:.4rem 1rem .6rem 2.5rem">
                        <i class="fas fa-notes-medical" style="color:#d97706"></i>
                        <strong>Medical Notes:</strong> <?= htmlspecialchars($p['medical_notes'], ENT_QUOTES, 'UTF-8') ?>
                    </td>
                </tr>
                <?php endif; ?>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<script>
document.getElementById('patientSearch').addEventListener('input', function () {
    const q = this.value.toLowerCase();
    document.querySelectorAll('#patientsTable tbody tr').forEach(row => {
        if (row.style.background === 'rgb(255, 251, 235)') return; // skip notes rows
        const text = row.textContent.toLowerCase();
        row.style.display = !q || text.includes(q) ? '' : 'none';
        // Also hide/show the notes row that follows
        const next = row.nextElementSibling;
        if (next && next.style.background === 'rgb(255, 251, 235)') {
            next.style.display = row.style.display;
        }
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
