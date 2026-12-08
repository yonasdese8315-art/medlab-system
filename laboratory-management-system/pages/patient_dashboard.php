
<?php
require_once __DIR__ . '/../includes/auth_check.php';
$auth = new AuthController();
$auth->requireRole('Patient');

require_once __DIR__ . '/../models/Patient.php';
$patientModel = new Patient();

$userId  = (int)$_SESSION['user_id'];
$patient = $patientModel->getByUserId($userId);

// If no patient profile yet, create one
if (!$patient) {
    $patientModel->createOrUpdate($userId, []);
    $patient = $patientModel->getByUserId($userId);
}

// Hard stop if patient record still missing (DB issue)
if (!$patient) {
    die('<p style="font-family:sans-serif;padding:2rem;color:red">Error: Could not load patient profile. Please contact the administrator.</p>');
}

$patientId    = (int)$patient['id'];
$requests     = $patientModel->getRequestsByPatient($patientId);
$results      = $patientModel->getReleasedResultsByPatient($patientId);
$appointments = $patientModel->getAppointmentsByPatient($patientId);
$statusCounts = $patientModel->countRequestsByStatus($patientId);

// Build status map
$statusMap = [];
foreach ($statusCounts as $row) $statusMap[$row['status']] = $row['total'];

$totalTests     = array_sum(array_column($statusCounts, 'total'));
$pendingTests   = $statusMap['Pending'] ?? 0;
$completedTests = $statusMap['Completed'] ?? 0;
$upcomingAppts  = array_filter($appointments, fn($a) => $a['appointment_date'] >= date('Y-m-d') && $a['status'] === 'Scheduled');

$pageTitle = 'My Health Portal';

function reqBadge(string $s): string {
    $map = ['Pending'=>'badge-warning','Sample Collected'=>'badge-info','Processing'=>'badge-info','Completed'=>'badge-success','Cancelled'=>'badge-danger'];
    return '<span class="badge '.($map[$s]??'badge-secondary').'">'.htmlspecialchars($s,ENT_QUOTES,'UTF-8').'</span>';
}
function interpBadge(string $s): string {
    $map = ['Normal'=>'badge-success','Abnormal Low'=>'badge-warning','Abnormal High'=>'badge-danger','Critical'=>'badge-danger'];
    return '<span class="badge '.($map[$s]??'badge-secondary').'">'.htmlspecialchars($s,ENT_QUOTES,'UTF-8').'</span>';
}
?>
<?php require_once __DIR__ . '/../includes/header.php'; ?>

<div class="page-header">
    <div>
        <h1><i class="fas fa-heartbeat"></i> My Health Portal</h1>
        <p style="color:var(--muted);font-size:.88rem;margin-top:.2rem">
            Welcome, <strong><?= htmlspecialchars($_SESSION['user_name'], ENT_QUOTES, 'UTF-8') ?></strong>
            &mdash; <?= date('l, F j, Y') ?>
        </p>
    </div>
    <a href="<?= BASE_URL ?>/pages/patient_profile.php" class="btn btn-secondary">
        <i class="fas fa-user-edit"></i> Complete My Profile
    </a>
</div>

<?php if (empty($patient['date_of_birth'])): ?>
<div class="alert alert-info" style="margin-bottom:1.25rem">
    <i class="fas fa-info-circle"></i>
    <strong>Complete your profile</strong> — Add your date of birth, blood group, and contact details so lab staff can serve you better.
    <a href="<?= BASE_URL ?>/pages/patient_profile.php" style="margin-left:.5rem;font-weight:600">Update Profile &rarr;</a>
</div>
<?php endif; ?>

<!-- Stat Cards -->
<div class="stats-grid">
    <div class="stat-card blue">
        <div class="stat-icon"><i class="fas fa-flask"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= $totalTests ?></div>
            <div class="stat-label">Total Tests</div>
        </div>
    </div>
    <div class="stat-card orange">
        <div class="stat-icon"><i class="fas fa-hourglass-half"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= $pendingTests + ($statusMap['Processing'] ?? 0) + ($statusMap['Sample Collected'] ?? 0) ?></div>
            <div class="stat-label">In Progress</div>
        </div>
    </div>
    <div class="stat-card green">
        <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= $completedTests ?></div>
            <div class="stat-label">Results Ready</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="color:var(--primary)"><i class="fas fa-calendar-check"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= count($upcomingAppts) ?></div>
            <div class="stat-label">Upcoming Appointments</div>
        </div>
    </div>
</div>

<div class="dashboard-grid">

    <!-- Recent Test Requests -->
    <div class="card">
        <div class="card-header">
            <h2><i class="fas fa-flask"></i> My Test Requests</h2>
            <a href="<?= BASE_URL ?>/pages/patient_tests.php" class="btn btn-sm btn-secondary">
                <i class="fas fa-list"></i> View All
            </a>
        </div>
        <?php $recent = array_slice($requests, 0, 5); ?>
        <?php if (empty($recent)): ?>
            <div class="empty-state"><i class="fas fa-flask"></i><p>No test requests yet.</p></div>
        <?php else: ?>
        <div class="table-responsive">
            <table>
                <thead><tr><th>Test</th><th>Date</th><th>Priority</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($recent as $r): ?>
                <tr>
                    <td>
                        <strong><?= htmlspecialchars($r['test_name'], ENT_QUOTES, 'UTF-8') ?></strong>
                        <small style="color:var(--muted);display:block"><?= htmlspecialchars($r['category'], ENT_QUOTES, 'UTF-8') ?></small>
                    </td>
                    <td><?= date('M j, Y', strtotime($r['request_date'])) ?></td>
                    <td>
                        <?php $pc = ['Routine'=>'badge-secondary','Urgent'=>'badge-warning','STAT'=>'badge-danger']; ?>
                        <span class="badge <?= $pc[$r['priority']] ?? 'badge-secondary' ?>"><?= $r['priority'] ?></span>
                    </td>
                    <td><?= reqBadge($r['status']) ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div style="padding:.5rem 0 0;text-align:right">
            <a href="<?= BASE_URL ?>/pages/patient_tests.php" style="font-size:.82rem">View all tests &rarr;</a>
        </div>
        <?php endif; ?>
    </div>

    <!-- Latest Results -->
    <div class="card">
        <div class="card-header">
            <h2><i class="fas fa-file-medical-alt"></i> Latest Results</h2>
            <a href="<?= BASE_URL ?>/pages/patient_results.php" class="btn btn-sm btn-secondary">View All</a>
        </div>
        <?php $latestResults = array_slice($results, 0, 5); ?>
        <?php if (empty($latestResults)): ?>
            <div class="empty-state"><i class="fas fa-file-medical-alt"></i><p>No results available yet.</p></div>
        <?php else: ?>
        <div class="table-responsive">
            <table>
                <thead><tr><th>Test</th><th>Result</th><th>Interpretation</th><th>Date</th></tr></thead>
                <tbody>
                <?php foreach ($latestResults as $res): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($res['test_name'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                    <td>
                        <?= htmlspecialchars($res['result_value'], ENT_QUOTES, 'UTF-8') ?>
                        <?php if ($res['unit']): ?>
                            <small style="color:var(--muted)"><?= htmlspecialchars($res['unit'], ENT_QUOTES, 'UTF-8') ?></small>
                        <?php endif; ?>
                    </td>
                    <td><?= interpBadge($res['interpretation']) ?></td>
                    <td><?= date('M j, Y', strtotime($res['result_date'])) ?></td>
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
            <h2><i class="fas fa-calendar-alt"></i> My Appointments</h2>
            <a href="<?= BASE_URL ?>/pages/patient_appointments.php" class="btn btn-sm btn-secondary">View All</a>
        </div>
        <?php $upcoming = array_slice(array_values($upcomingAppts), 0, 4); ?>
        <?php if (empty($upcoming)): ?>
            <div class="empty-state"><i class="fas fa-calendar-alt"></i><p>No upcoming appointments.</p></div>
        <?php else: ?>
        <ul style="list-style:none;padding:0;margin:0">
            <?php foreach ($upcoming as $a): ?>
            <li style="display:flex;align-items:center;gap:.85rem;padding:.75rem 0;border-bottom:1px solid #f1f5f9">
                <div style="min-width:46px;text-align:center;background:var(--primary);color:#fff;border-radius:8px;padding:.35rem .4rem;line-height:1.1">
                    <span style="display:block;font-size:1.1rem;font-weight:700"><?= date('d', strtotime($a['appointment_date'])) ?></span>
                    <span style="display:block;font-size:.65rem;text-transform:uppercase;opacity:.85"><?= date('M', strtotime($a['appointment_date'])) ?></span>
                </div>
                <div>
                    <strong style="font-size:.9rem"><?= htmlspecialchars($a['purpose'], ENT_QUOTES, 'UTF-8') ?></strong>
                    <div style="font-size:.78rem;color:var(--muted)">
                        <i class="fas fa-clock"></i> <?= date('g:i A', strtotime($a['appointment_time'])) ?>
                    </div>
                </div>
            </li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>
    </div>

    <!-- Quick Info Card -->
    <div class="card">
        <div class="card-header">
            <h2><i class="fas fa-id-card"></i> My Health Info</h2>
            <a href="<?= BASE_URL ?>/pages/patient_profile.php" class="btn btn-sm btn-secondary">Edit</a>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:.75rem;font-size:.875rem">
            <?php
            $fields = [
                ['fa-birthday-cake','Date of Birth', $patient['date_of_birth'] ? date('M j, Y', strtotime($patient['date_of_birth'])) : '—'],
                ['fa-venus-mars',   'Gender',        $patient['gender'] ?? '—'],
                ['fa-tint',         'Blood Group',   $patient['blood_group'] ?? '—'],
                ['fa-phone',        'Phone',         $patient['phone'] ?? '—'],
                ['fa-user-friends', 'Emergency Contact', $patient['emergency_contact'] ?? '—'],
                ['fa-phone-alt',    'Emergency Phone',   $patient['emergency_phone'] ?? '—'],
            ];
            foreach ($fields as [$icon, $label, $value]):
            ?>
            <div style="padding:.5rem;background:#f8fafc;border-radius:6px">
                <div style="font-size:.7rem;font-weight:700;text-transform:uppercase;color:var(--muted);margin-bottom:.2rem">
                    <i class="fas <?= $icon ?>" style="color:var(--primary);width:14px"></i> <?= $label ?>
                </div>
                <div style="font-weight:600;color:var(--text)"><?= htmlspecialchars($value, ENT_QUOTES, 'UTF-8') ?></div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
