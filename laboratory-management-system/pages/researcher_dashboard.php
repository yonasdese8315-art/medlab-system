<?php
require_once __DIR__ . '/../includes/auth_check.php';
$auth = new AuthController();
$auth->requireRole('Researcher');

require_once __DIR__ . '/../models/Experiment.php';
require_once __DIR__ . '/../models/Schedule.php';
require_once __DIR__ . '/../models/Equipment.php';

$experimentModel = new Experiment();
$scheduleModel   = new Schedule();
$equipmentModel  = new Equipment();

$userId = (int)$_SESSION['user_id'];

// Only this researcher's experiments — direct DB query
$myExp      = $experimentModel->getPaginatedByResearcher($userId, 1, 100);
$expByStatus = [];
foreach ($myExp as $e) {
    $expByStatus[$e['status']] = ($expByStatus[$e['status']] ?? 0) + 1;
}

// Upcoming schedules booked by this user — filtered at DB level
$allSched  = $scheduleModel->getUpcoming();
$mySched   = array_filter($allSched, fn($s) => (int)($s['booked_by'] ?? 0) === $userId);

// Recent experiments (this researcher)
$recentExp = array_slice(array_values($myExp), 0, 5);

// All equipment (read-only view)
$equipByStatus = $equipmentModel->countByStatus();

$pageTitle = 'Researcher Dashboard';

function rBadge(string $s): string {
    $map = [
        'Ongoing'   => 'badge-info',   'Completed' => 'badge-success',
        'Paused'    => 'badge-warning', 'Cancelled' => 'badge-danger',
        'Scheduled' => 'badge-info',   'Done'      => 'badge-success',
        'Available' => 'badge-success','In Use'    => 'badge-info',
        'Maintenance'=> 'badge-warning','Retired'  => 'badge-secondary',
    ];
    return '<span class="badge '.($map[$s]??'badge-secondary').'">'.htmlspecialchars($s,ENT_QUOTES,'UTF-8').'</span>';
}
?>
<?php require_once __DIR__ . '/../includes/header.php'; ?>

<div class="page-header">
    <h1><i class="fas fa-microscope"></i> Researcher Dashboard</h1>
    <span style="color:var(--muted);font-size:.88rem">
        Welcome, <strong><?= htmlspecialchars($_SESSION['user_name'], ENT_QUOTES, 'UTF-8') ?></strong>
        &mdash; <?= date('l, F j, Y') ?>
    </span>
</div>

<!-- Stat Cards -->
<div class="stats-grid">
    <div class="stat-card blue">
        <div class="stat-icon"><i class="fas fa-vial"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= count($myExp) ?></div>
            <div class="stat-label">My Experiments</div>
        </div>
    </div>
    <div class="stat-card green">
        <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= $expByStatus['Completed'] ?? 0 ?></div>
            <div class="stat-label">Completed</div>
        </div>
    </div>
    <div class="stat-card orange">
        <div class="stat-icon"><i class="fas fa-spinner"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= $expByStatus['Ongoing'] ?? 0 ?></div>
            <div class="stat-label">Ongoing</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="color:var(--primary)"><i class="fas fa-calendar-check"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= count($mySched) ?></div>
            <div class="stat-label">My Upcoming Schedules</div>
        </div>
    </div>
</div>

<div class="dashboard-grid">

    <!-- My Recent Experiments -->
    <div class="card">
        <div class="card-header">
            <h2><i class="fas fa-vial"></i> My Experiments</h2>
            <a href="<?= BASE_URL ?>/pages/experiments.php" class="btn btn-sm btn-primary">
                <i class="fas fa-plus"></i> New
            </a>
        </div>
        <?php if (empty($recentExp)): ?>
            <div class="empty-state"><i class="fas fa-vial"></i><p>No experiments yet. Start one!</p></div>
        <?php else: ?>
        <div class="table-responsive">
            <table>
                <thead><tr><th>Title</th><th>Start Date</th><th>Status</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($recentExp as $exp): ?>
                    <tr>
                        <td><a href="<?= BASE_URL ?>/pages/view_experiment.php?id=<?= $exp['id'] ?>"><strong><?= htmlspecialchars($exp['title'], ENT_QUOTES, 'UTF-8') ?></strong></a></td>
                        <td><?= htmlspecialchars($exp['start_date'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= rBadge($exp['status']) ?></td>
                        <td><a href="<?= BASE_URL ?>/pages/experiments.php?edit=<?= $exp['id'] ?>" class="btn btn-sm btn-warning btn-icon"><i class="fas fa-edit"></i></a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>

    <!-- My Upcoming Schedules -->
    <div class="card">
        <div class="card-header">
            <h2><i class="fas fa-calendar-alt"></i> My Upcoming Schedules</h2>
            <a href="<?= BASE_URL ?>/pages/lab_schedule.php" class="btn btn-sm btn-primary">
                <i class="fas fa-plus"></i> Book
            </a>
        </div>
        <?php if (empty($mySched)): ?>
            <div class="empty-state"><i class="fas fa-calendar-alt"></i><p>No upcoming schedules.</p></div>
        <?php else: ?>
        <div class="table-responsive">
            <table>
                <thead><tr><th>Title</th><th>Date</th><th>Equipment</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($mySched as $s): ?>
                    <tr>
                        <td><?= htmlspecialchars($s['title'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($s['scheduled_date'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($s['equipment_name'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= rBadge($s['status']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>

    <!-- Equipment Status (read-only) -->
    <div class="card">
        <div class="card-header">
            <h2><i class="fas fa-flask"></i> Equipment Availability</h2>
            <a href="<?= BASE_URL ?>/pages/equipment.php" class="btn btn-sm btn-secondary">View All</a>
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
                        <td><?= rBadge($row['status']) ?></td>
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
            <h2><i class="fas fa-chart-pie"></i> My Experiments by Status</h2>
        </div>
        <?php if (empty($expByStatus)): ?>
            <div class="empty-state"><i class="fas fa-chart-pie"></i><p>No data yet.</p></div>
        <?php else: ?>
        <div class="table-responsive">
            <table>
                <thead><tr><th>Status</th><th>Count</th></tr></thead>
                <tbody>
                <?php foreach ($expByStatus as $status => $count): ?>
                    <tr>
                        <td><?= rBadge($status) ?></td>
                        <td><strong><?= $count ?></strong></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

