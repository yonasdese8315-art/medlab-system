<?php
/**
 * Doctor Dashboard
 * Accessible by: Doctor
 */
require_once __DIR__ . '/../includes/auth_check.php';
$auth = new AuthController();
$auth->requireRole('Doctor');

require_once __DIR__ . '/../models/Patient.php';
require_once __DIR__ . '/../models/AuditLog.php';

$patientModel = new Patient();
$db           = getDB();
$userId       = (int)$_SESSION['user_id'];

// ── Stats ──────────────────────────────────────────────────────────────
// All test requests ordered by this doctor
$myOrdersStmt = $db->prepare(
    "SELECT COUNT(*) FROM test_requests WHERE requested_by = :uid"
);
$myOrdersStmt->execute([':uid' => $userId]);
$totalOrders = (int)$myOrdersStmt->fetchColumn();

// Pending orders (not yet completed/cancelled)
$pendingStmt = $db->prepare(
    "SELECT COUNT(*) FROM test_requests
     WHERE requested_by = :uid AND status NOT IN ('Completed','Cancelled')"
);
$pendingStmt->execute([':uid' => $userId]);
$pendingOrders = (int)$pendingStmt->fetchColumn();

// Results ready (completed, released) for doctor's orders
$resultsReadyStmt = $db->prepare(
    "SELECT COUNT(*) FROM test_requests tr
     JOIN test_results res ON res.request_id = tr.id
     WHERE tr.requested_by = :uid AND res.is_released = 1
       AND tr.status = 'Completed'"
);
$resultsReadyStmt->execute([':uid' => $userId]);
$resultsReady = (int)$resultsReadyStmt->fetchColumn();

// Today's appointments
$todayAppts = count(array_filter(
    $patientModel->getAllAppointments(),
    fn($a) => $a['appointment_date'] === date('Y-m-d') && $a['status'] === 'Scheduled'
));

// Total patients (all registered)
$totalPatients = (int)$db->query(
    "SELECT COUNT(*) FROM users WHERE LOWER(role) = 'patient'"
)->fetchColumn();

// Recent orders by this doctor
$recentOrdersStmt = $db->prepare(
    "SELECT tr.id, tr.request_date, tr.priority, tr.status,
            lt.name AS test_name, lt.code AS test_code, lt.category,
            u.full_name AS patient_name,
            res.result_value, res.interpretation, res.is_released
     FROM test_requests tr
     JOIN lab_tests lt ON lt.id = tr.test_id
     JOIN patients p   ON p.id  = tr.patient_id
     JOIN users u      ON u.id  = p.user_id
     LEFT JOIN test_results res ON res.request_id = tr.id
     WHERE tr.requested_by = :uid
     ORDER BY tr.created_at DESC
     LIMIT 8"
);
$recentOrdersStmt->execute([':uid' => $userId]);
$recentOrders = $recentOrdersStmt->fetchAll();

// Upcoming appointments (today and future)
$upcomingAppts = array_filter(
    $patientModel->getAllAppointments(),
    fn($a) => $a['appointment_date'] >= date('Y-m-d') && $a['status'] === 'Scheduled'
);
$upcomingAppts = array_slice(array_values($upcomingAppts), 0, 5);

$pageTitle = 'Doctor Dashboard';

function dBadge(string $s): string {
    $map = [
        'Pending'          => 'badge-warning',
        'Sample Collected' => 'badge-info',
        'Processing'       => 'badge-info',
        'Completed'        => 'badge-success',
        'Cancelled'        => 'badge-danger',
    ];
    return '<span class="badge ' . ($map[$s] ?? 'badge-secondary') . '">'
         . htmlspecialchars($s, ENT_QUOTES, 'UTF-8') . '</span>';
}
function interpBadge(string $s): string {
    $map = ['Normal'=>'badge-success','Abnormal Low'=>'badge-warning','Abnormal High'=>'badge-danger','Critical'=>'badge-danger'];
    return '<span class="badge ' . ($map[$s] ?? 'badge-secondary') . '">'
         . htmlspecialchars($s, ENT_QUOTES, 'UTF-8') . '</span>';
}
?>
<?php require_once __DIR__ . '/../includes/header.php'; ?>

<div class="page-header">
    <div>
        <h1><i class="fas fa-user-md"></i> Doctor Dashboard</h1>
        <p style="color:var(--muted);font-size:.88rem;margin-top:.2rem">
            Welcome, <strong>Dr. <?= htmlspecialchars($_SESSION['user_name'], ENT_QUOTES, 'UTF-8') ?></strong>
            &mdash; <?= date('l, F j, Y') ?>
        </p>
    </div>
    <a href="<?= BASE_URL ?>/pages/doctor_order_test.php" class="btn btn-primary">
        <i class="fas fa-flask"></i> Order Lab Test
    </a>
</div>

<!-- Stat Cards -->
<div class="stats-grid">
    <div class="stat-card blue">
        <div class="stat-icon"><i class="fas fa-flask"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= $totalOrders ?></div>
            <div class="stat-label">Total Orders</div>
        </div>
    </div>
    <div class="stat-card orange">
        <div class="stat-icon"><i class="fas fa-hourglass-half"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= $pendingOrders ?></div>
            <div class="stat-label">Pending Orders</div>
        </div>
    </div>
    <div class="stat-card green">
        <div class="stat-icon"><i class="fas fa-file-medical-alt"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= $resultsReady ?></div>
            <div class="stat-label">Results Ready</div>
        </div>
    </div>
    <div class="stat-card" style="border-left-color:#a78bfa">
        <div class="stat-icon" style="color:#a78bfa"><i class="fas fa-calendar-check"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= $todayAppts ?></div>
            <div class="stat-label">Today's Appointments</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="color:var(--primary)"><i class="fas fa-user-injured"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= $totalPatients ?></div>
            <div class="stat-label">Registered Patients</div>
        </div>
    </div>
</div>

<div class="dashboard-grid">

    <!-- Recent Lab Orders -->
    <div class="card" style="grid-column:1 / -1">
        <div class="card-header">
            <h2><i class="fas fa-vials"></i> My Recent Lab Orders</h2>
            <a href="<?= BASE_URL ?>/pages/doctor_results.php" class="btn btn-sm btn-secondary">View All Results</a>
        </div>
        <?php if (empty($recentOrders)): ?>
            <div class="empty-state">
                <i class="fas fa-vials"></i>
                <p>No lab orders yet. <a href="<?= BASE_URL ?>/pages/doctor_order_test.php">Order a test</a> for a patient.</p>
            </div>
        <?php else: ?>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Patient</th>
                        <th>Test</th>
                        <th>Category</th>
                        <th>Priority</th>
                        <th>Date</th>
                        <th>Status</th>
                        <th>Result</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($recentOrders as $i => $r): ?>
                    <tr>
                        <td style="color:var(--muted);font-size:.8rem"><?= $i + 1 ?></td>
                        <td><strong><?= htmlspecialchars($r['patient_name'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                        <td>
                            <?= htmlspecialchars($r['test_name'], ENT_QUOTES, 'UTF-8') ?>
                            <code style="font-size:.7rem;background:#f1f5f9;padding:.1rem .3rem;border-radius:3px;margin-left:.3rem">
                                <?= htmlspecialchars($r['test_code'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                            </code>
                        </td>
                        <td style="font-size:.82rem;color:var(--muted)"><?= htmlspecialchars($r['category'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td>
                            <?php $pc = ['Routine'=>'badge-secondary','Urgent'=>'badge-warning','STAT'=>'badge-danger']; ?>
                            <span class="badge <?= $pc[$r['priority']] ?? 'badge-secondary' ?>"><?= $r['priority'] ?></span>
                        </td>
                        <td style="font-size:.82rem;color:var(--muted)"><?= date('M j, Y', strtotime($r['request_date'])) ?></td>
                        <td><?= dBadge($r['status']) ?></td>
                        <td>
                            <?php if ($r['result_value'] && $r['is_released']): ?>
                                <?= interpBadge($r['interpretation']) ?>
                                <span style="font-size:.8rem;margin-left:.3rem"><?= htmlspecialchars($r['result_value'], ENT_QUOTES, 'UTF-8') ?></span>
                            <?php elseif ($r['result_value'] && !$r['is_released']): ?>
                                <span class="badge badge-warning" style="font-size:.7rem"><i class="fas fa-lock"></i> Pending Release</span>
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

    <!-- Upcoming Appointments -->
    <div class="card">
        <div class="card-header">
            <h2><i class="fas fa-calendar-alt"></i> Upcoming Appointments</h2>
            <a href="<?= BASE_URL ?>/pages/appointments.php" class="btn btn-sm btn-secondary">View All</a>
        </div>
        <?php if (empty($upcomingAppts)): ?>
            <div class="empty-state"><i class="fas fa-calendar-alt"></i><p>No upcoming appointments.</p></div>
        <?php else: ?>
        <ul style="list-style:none;padding:0;margin:0">
            <?php foreach ($upcomingAppts as $a): ?>
            <li style="display:flex;align-items:center;gap:.85rem;padding:.75rem 0;border-bottom:1px solid var(--border)">
                <div style="min-width:46px;text-align:center;background:var(--primary);color:#fff;border-radius:8px;padding:.35rem .4rem;line-height:1.1">
                    <span style="display:block;font-size:1.1rem;font-weight:700"><?= date('d', strtotime($a['appointment_date'])) ?></span>
                    <span style="display:block;font-size:.65rem;text-transform:uppercase;opacity:.85"><?= date('M', strtotime($a['appointment_date'])) ?></span>
                </div>
                <div>
                    <strong style="font-size:.9rem"><?= htmlspecialchars($a['patient_name'] ?? '—', ENT_QUOTES, 'UTF-8') ?></strong>
                    <div style="font-size:.78rem;color:var(--muted)">
                        <?= htmlspecialchars($a['purpose'], ENT_QUOTES, 'UTF-8') ?>
                        &mdash; <i class="fas fa-clock"></i> <?= date('g:i A', strtotime($a['appointment_time'])) ?>
                    </div>
                </div>
            </li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>
    </div>

    <!-- Quick Actions -->
    <div class="card">
        <div class="card-header">
            <h2><i class="fas fa-bolt"></i> Quick Actions</h2>
        </div>
        <div style="display:flex;flex-direction:column;gap:.75rem">
            <a href="<?= BASE_URL ?>/pages/doctor_order_test.php" class="btn btn-primary" style="justify-content:flex-start">
                <i class="fas fa-flask"></i> Order Lab Test for Patient
            </a>
            <a href="<?= BASE_URL ?>/pages/doctor_patients.php" class="btn btn-secondary" style="justify-content:flex-start">
                <i class="fas fa-user-injured"></i> View All Patients
            </a>
            <a href="<?= BASE_URL ?>/pages/doctor_results.php" class="btn btn-secondary" style="justify-content:flex-start">
                <i class="fas fa-file-medical-alt"></i> View Lab Results
            </a>
            <a href="<?= BASE_URL ?>/pages/appointments.php" class="btn btn-secondary" style="justify-content:flex-start">
                <i class="fas fa-calendar-check"></i> Manage Appointments
            </a>
        </div>
    </div>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
