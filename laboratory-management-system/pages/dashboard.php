<?php
require_once __DIR__ . '/../includes/auth_check.php';
$auth = new AuthController();
$auth->requireLogin();

require_once __DIR__ . '/../models/Equipment.php';
require_once __DIR__ . '/../models/Experiment.php';
require_once __DIR__ . '/../models/Schedule.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Patient.php';

$equipmentModel  = new Equipment();
$experimentModel = new Experiment();
$scheduleModel   = new Schedule();
$userModel       = new User();
$patientModel    = new Patient();

$equipByStatus  = $equipmentModel->countByStatus();
$expByStatus    = $experimentModel->countByStatus();
$totalEquip     = array_sum(array_column($equipByStatus, 'total'));
$totalExp       = array_sum(array_column($expByStatus,   'total'));
$totalUsers     = $userModel->countAll();
$totalSchedules = $scheduleModel->countAll();
$totalPatients  = $patientModel->countAll();

// Count patients = any user who is NOT Admin, Researcher, or Technician
$db = getDB();
$totalPatientUsers = (int) $db->query(
    "SELECT COUNT(*) FROM users
     WHERE LOWER(role) NOT IN ('admin','researcher','technician','doctor')"
)->fetchColumn();
$totalPatients = max($totalPatients, $totalPatientUsers);
$upcoming       = $scheduleModel->getUpcoming();
$recentExp      = $experimentModel->getRecent(5);
$recentPatients = $patientModel->getAll();

// Show ALL non-staff users as patients (anyone not Admin/Researcher/Technician)
$allPatientUsers = $db->query(
    "SELECT u.id, u.full_name, u.username, u.email, u.created_at AS registered_at,
            p.gender, p.blood_group, p.phone
     FROM users u
     LEFT JOIN patients p ON p.user_id = u.id
     WHERE LOWER(u.role) NOT IN ('admin','researcher','technician','doctor')
     ORDER BY u.created_at DESC"
)->fetchAll();
if (count($allPatientUsers) >= count($recentPatients)) {
    $recentPatients = $allPatientUsers;
}

$pageTitle = 'Dashboard';

function statusBadge(string $status): string {
    $map = [
        'Available'   => 'badge-success',  'In Use'     => 'badge-info',
        'Maintenance' => 'badge-warning',  'Retired'    => 'badge-secondary',
        'Ongoing'     => 'badge-info',     'Completed'  => 'badge-success',
        'Paused'      => 'badge-warning',  'Cancelled'  => 'badge-danger',
        'Scheduled'   => 'badge-info',     'Done'       => 'badge-success',
    ];
    $cls = $map[$status] ?? 'badge-secondary';
    return '<span class="badge ' . $cls . '">' . htmlspecialchars($status, ENT_QUOTES, 'UTF-8') . '</span>';
}
?>
<?php require_once __DIR__ . '/../includes/header.php'; ?>

<div class="page-header">
    <h1><i class="fas fa-tachometer-alt"></i> Dashboard</h1>
    <span style="color:var(--muted);font-size:.88rem">
        Welcome back, <strong><?= htmlspecialchars($_SESSION['user_name'], ENT_QUOTES, 'UTF-8') ?></strong>
        &mdash; <?= date('l, F j, Y') ?>
    </span>
</div>

<!-- Stat Cards -->
<div class="stats-grid">
    <div class="stat-card blue">
        <div class="stat-icon"><i class="fas fa-flask"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= $totalEquip ?></div>
            <div class="stat-label">Total Equipment</div>
        </div>
    </div>
    <div class="stat-card green">
        <div class="stat-icon"><i class="fas fa-vial"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= $totalExp ?></div>
            <div class="stat-label">Experiments</div>
        </div>
    </div>
    <div class="stat-card orange">
        <div class="stat-icon"><i class="fas fa-calendar-alt"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= $totalSchedules ?></div>
            <div class="stat-label">Total Schedules</div>
        </div>
    </div>
    <div class="stat-card" style="--card-accent:#8b5cf6">
        <div class="stat-icon" style="color:#8b5cf6"><i class="fas fa-user-injured"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= $totalPatients ?></div>
            <div class="stat-label">Registered Patients</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="color:var(--primary)"><i class="fas fa-users"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= $totalUsers ?></div>
            <div class="stat-label">System Users</div>
        </div>
    </div>
</div>

<!-- Dashboard Grid -->
<div class="dashboard-grid">

    <!-- Recent Experiments -->
    <div class="card">
        <div class="card-header">
            <h2><i class="fas fa-vial"></i> Recent Experiments</h2>
            <a href="<?= BASE_URL ?>/pages/experiments.php" class="btn btn-sm btn-secondary">View All</a>
        </div>
        <?php if (empty($recentExp)): ?>
            <div class="empty-state"><i class="fas fa-vial"></i><p>No experiments yet.</p></div>
        <?php else: ?>
        <div class="table-responsive">
            <table>
                <thead><tr><th>Title</th><th>Researcher</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($recentExp as $exp): ?>
                    <tr>
                        <td>
                            <a href="<?= BASE_URL ?>/pages/view_experiment.php?id=<?= $exp['id'] ?>">
                                <?= htmlspecialchars($exp['title'], ENT_QUOTES, 'UTF-8') ?>
                            </a>
                        </td>
                        <td><?= htmlspecialchars($exp['researcher_name'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= statusBadge($exp['status']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>

    <!-- Upcoming Schedules -->
    <div class="card">
        <div class="card-header">
            <h2><i class="fas fa-calendar-alt"></i> Upcoming Schedules</h2>
            <a href="<?= BASE_URL ?>/pages/lab_schedule.php" class="btn btn-sm btn-secondary">View All</a>
        </div>
        <?php if (empty($upcoming)): ?>
            <div class="empty-state"><i class="fas fa-calendar-alt"></i><p>No upcoming schedules.</p></div>
        <?php else: ?>
        <div class="table-responsive">
            <table>
                <thead><tr><th>Title</th><th>Date</th><th>Equipment</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($upcoming as $s): ?>
                    <tr>
                        <td><?= htmlspecialchars($s['title'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($s['scheduled_date'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($s['equipment_name'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= statusBadge($s['status']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>

    <!-- Equipment Status Summary -->
    <div class="card">
        <div class="card-header">
            <h2><i class="fas fa-flask"></i> Equipment by Status</h2>
            <a href="<?= BASE_URL ?>/pages/equipment.php" class="btn btn-sm btn-secondary">Manage</a>
        </div>
        <?php if (empty($equipByStatus)): ?>
            <div class="empty-state"><i class="fas fa-flask"></i><p>No equipment records.</p></div>
        <?php else: ?>
        <div class="table-responsive">
            <table>
                <thead><tr><th>Status</th><th>Count</th></tr></thead>
                <tbody>
                <?php foreach ($equipByStatus as $row): ?>
                    <tr>
                        <td><?= statusBadge($row['status']) ?></td>
                        <td><strong><?= $row['total'] ?></strong></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>

    <!-- Experiment Status Summary -->
    <div class="card">
        <div class="card-header">
            <h2><i class="fas fa-chart-pie"></i> Experiments by Status</h2>
            <a href="<?= BASE_URL ?>/pages/experiments.php" class="btn btn-sm btn-secondary">Manage</a>
        </div>
        <?php if (empty($expByStatus)): ?>
            <div class="empty-state"><i class="fas fa-vial"></i><p>No experiment records.</p></div>
        <?php else: ?>
        <div class="table-responsive">
            <table>
                <thead><tr><th>Status</th><th>Count</th></tr></thead>
                <tbody>
                <?php foreach ($expByStatus as $row): ?>
                    <tr>
                        <td><?= statusBadge($row['status']) ?></td>
                        <td><strong><?= $row['total'] ?></strong></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>

    <!-- Recent Patients -->
    <div class="card" style="grid-column: 1 / -1">
        <div class="card-header">
            <h2>
                <i class="fas fa-user-injured"></i> Registered Patients
                <span class="badge badge-info" style="margin-left:.5rem;font-size:.75rem;vertical-align:middle"><?= $totalPatients ?> total</span>
            </h2>
            <a href="<?= BASE_URL ?>/pages/users.php" class="btn btn-sm btn-secondary">View All Users</a>
        </div>
        <?php $latestPatients = array_slice($recentPatients, 0, 10); ?>
        <?php if (empty($latestPatients)): ?>
            <div class="empty-state"><i class="fas fa-user-injured"></i><p>No patients registered yet.</p></div>
        <?php else: ?>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Full Name</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Gender</th>
                        <th>Registered</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($latestPatients as $i => $p): ?>
                    <tr>
                        <td style="color:var(--muted);font-size:.82rem"><?= $i + 1 ?></td>
                        <td><strong><?= htmlspecialchars($p['full_name'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                        <td style="color:var(--muted)">@<?= htmlspecialchars($p['username'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($p['email'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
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
                        <td style="color:var(--muted);font-size:.82rem">
                            <?= !empty($p['registered_at']) ? date('M j, Y', strtotime($p['registered_at'])) : '—' ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

