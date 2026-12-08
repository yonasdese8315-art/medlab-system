<?php
require_once __DIR__ . '/../includes/auth_check.php';
$auth = new AuthController();
$auth->requireRole('Technician');

require_once __DIR__ . '/../models/Equipment.php';
require_once __DIR__ . '/../models/Schedule.php';
require_once __DIR__ . '/../models/Patient.php';

$equipmentModel = new Equipment();
$scheduleModel  = new Schedule();
$patientModel   = new Patient();

$userId = (int)$_SESSION['user_id'];

$equipByStatus    = $equipmentModel->countByStatus();
$totalEquip       = array_sum(array_column($equipByStatus, 'total'));
$upcoming         = $scheduleModel->getUpcoming();
$calibrationDue   = $equipmentModel->getCalibrationDue(30);
$warrantyExpiring = $equipmentModel->getWarrantyExpiring(90);

$allRequests     = $patientModel->getAllRequests();
$pendingCount    = count(array_filter($allRequests, fn($r) => $r['status'] === 'Pending'));
$processingCount = count(array_filter($allRequests, fn($r) => in_array($r['status'], ['Sample Collected','Processing'])));
$todayAppts      = count(array_filter($patientModel->getAllAppointments(),
    fn($a) => $a['appointment_date'] === date('Y-m-d') && $a['status'] === 'Scheduled'));

$pageTitle = 'Technician Dashboard';

function tBadge(string $s): string {
    $map = [
        'Available'  => 'badge-success', 'In Use'   => 'badge-info',
        'Maintenance'=> 'badge-warning',  'Retired'  => 'badge-secondary',
        'Scheduled'  => 'badge-info',     'Done'     => 'badge-success',
        'Cancelled'  => 'badge-danger',
    ];
    return '<span class="badge '.($map[$s]??'badge-secondary').'">'.htmlspecialchars($s,ENT_QUOTES,'UTF-8').'</span>';
}
?>
<?php require_once __DIR__ . '/../includes/header.php'; ?>

<div class="page-header">
    <h1><i class="fas fa-tools"></i> Technician Dashboard</h1>
    <span style="color:var(--muted);font-size:.88rem">
        Welcome, <strong><?= htmlspecialchars($_SESSION['user_name'], ENT_QUOTES, 'UTF-8') ?></strong>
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
        <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
        <div class="stat-info">
            <?php $avail = array_sum(array_column(array_filter($equipByStatus, fn($r) => $r['status'] === 'Available'), 'total')); ?>
            <div class="stat-value"><?= $avail ?></div>
            <div class="stat-label">Available</div>
        </div>
    </div>
    <div class="stat-card orange">
        <div class="stat-icon"><i class="fas fa-hourglass-half"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= $pendingCount ?></div>
            <div class="stat-label">Pending Tests</div>
        </div>
    </div>
    <div class="stat-card" style="border-left-color:#8b5cf6">
        <div class="stat-icon" style="color:#8b5cf6"><i class="fas fa-spinner"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= $processingCount ?></div>
            <div class="stat-label">In Progress</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="color:var(--primary)"><i class="fas fa-calendar-alt"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= $todayAppts ?></div>
            <div class="stat-label">Today's Appointments</div>
        </div>
    </div>
    <div class="stat-card red">
        <div class="stat-icon"><i class="fas fa-crosshairs"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= count($calibrationDue) ?></div>
            <div class="stat-label">Calibration Due</div>
        </div>
    </div>
</div>

<!-- Alerts -->
<?php if ($pendingCount > 0): ?>
<div class="alert alert-warning" style="margin-bottom:1.25rem">
    <i class="fas fa-vials"></i>
    <strong><?= $pendingCount ?> pending test request(s)</strong> are waiting to be processed.
    <a href="<?= BASE_URL ?>/pages/test_requests.php?status=Pending" style="margin-left:.5rem;font-weight:600">Process Now &rarr;</a>
</div>
<?php endif; ?>

<?php if ($todayAppts > 0): ?>
<div class="alert alert-info" style="margin-bottom:1.25rem">
    <i class="fas fa-calendar-day"></i>
    <strong><?= $todayAppts ?> appointment(s) scheduled for today.</strong>
    <a href="<?= BASE_URL ?>/pages/appointments.php?status=Scheduled" style="margin-left:.5rem;font-weight:600">View Appointments &rarr;</a>
</div>
<?php endif; ?>

<?php if (!empty($calibrationDue)): ?>
<div class="alert alert-info" style="margin-bottom:1.25rem">
    <i class="fas fa-crosshairs"></i>
    <strong><?= count($calibrationDue) ?> equipment item(s)</strong> are due for calibration within 30 days.
    <a href="<?= BASE_URL ?>/pages/equipment.php" style="margin-left:.5rem;font-weight:600">View Equipment &rarr;</a>
</div>
<?php endif; ?>

<?php if (!empty($warrantyExpiring)): ?>
<div class="alert alert-danger" style="margin-bottom:1.25rem">
    <i class="fas fa-shield-alt"></i>
    <strong><?= count($warrantyExpiring) ?> equipment item(s)</strong> have warranties expiring within 90 days.
    <a href="<?= BASE_URL ?>/pages/equipment.php" style="margin-left:.5rem;font-weight:600">View Equipment &rarr;</a>
</div>
<?php endif; ?>

<div class="dashboard-grid">

    <!-- Equipment Status -->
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
                        <td><?= tBadge($row['status']) ?></td>
                        <td><strong><?= $row['total'] ?></strong></td>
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
                        <td><?= tBadge($s['status']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>

    <!-- Calibration Due -->
    <div class="card">
        <div class="card-header">
            <h2><i class="fas fa-crosshairs"></i> Calibration Due</h2>
            <a href="<?= BASE_URL ?>/pages/equipment.php" class="btn btn-sm btn-secondary">View Equipment</a>
        </div>
        <?php if (empty($calibrationDue)): ?>
            <div class="empty-state"><i class="fas fa-crosshairs"></i><p>No calibrations due. All good!</p></div>
        <?php else: ?>
        <div class="table-responsive">
            <table>
                <thead><tr><th>Equipment</th><th>Category</th><th>Due Date</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($calibrationDue as $e): ?>
                    <tr>
                        <td><a href="<?= BASE_URL ?>/pages/view_equipment.php?id=<?= $e['id'] ?>">
                            <strong><?= htmlspecialchars($e['name'], ENT_QUOTES, 'UTF-8') ?></strong>
                        </a></td>
                        <td><?= htmlspecialchars($e['category'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td>
                            <?= htmlspecialchars($e['next_calibration'], ENT_QUOTES, 'UTF-8') ?>
                            <?= $e['next_calibration'] < date('Y-m-d')
                                ? '<span class="badge badge-danger">Overdue</span>'
                                : '<span class="badge badge-warning">Due Soon</span>' ?>
                        </td>
                        <td><?= tBadge($e['status']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>

    <!-- Pending Test Requests -->
    <div class="card">
        <div class="card-header">
            <h2><i class="fas fa-vials"></i> Pending Test Requests</h2>
            <a href="<?= BASE_URL ?>/pages/test_requests.php" class="btn btn-sm btn-primary">
                <i class="fas fa-arrow-right"></i> Process
            </a>
        </div>
        <?php
        $pendingList = array_slice(
            array_filter($allRequests, fn($r) => $r['status'] === 'Pending'),
            0, 5
        );
        ?>
        <?php if (empty($pendingList)): ?>
            <div class="empty-state"><i class="fas fa-vials"></i><p>No pending requests. All caught up!</p></div>
        <?php else: ?>
        <div class="table-responsive">
            <table>
                <thead><tr><th>Patient</th><th>Test</th><th>Priority</th><th>Date</th></tr></thead>
                <tbody>
                <?php foreach ($pendingList as $r):
                    $pc = ['Routine'=>'badge-secondary','Urgent'=>'badge-warning','STAT'=>'badge-danger'];
                ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($r['patient_name'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                        <td><?= htmlspecialchars($r['test_name'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><span class="badge <?= $pc[$r['priority']] ?? 'badge-secondary' ?>"><?= $r['priority'] ?></span></td>
                        <td style="font-size:.82rem;color:var(--muted)"><?= date('M j', strtotime($r['request_date'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
