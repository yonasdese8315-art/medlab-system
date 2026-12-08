<?php
require_once __DIR__ . '/../includes/auth_check.php';
$auth = new AuthController();
$auth->requireLogin();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Equipment.php';
require_once __DIR__ . '/../models/Experiment.php';
require_once __DIR__ . '/../models/Schedule.php';

$db              = getDB();
$equipmentModel  = new Equipment();
$experimentModel = new Experiment();
$scheduleModel   = new Schedule();

// ── Badge helpers ──────────────────────────────────────────────────────────

function eqStatusBadge(string $s): string {
    $map = [
        'Available'   => 'badge-success',
        'In Use'      => 'badge-info',
        'Maintenance' => 'badge-warning',
        'Retired'     => 'badge-secondary',
    ];
    return '<span class="badge ' . ($map[$s] ?? 'badge-secondary') . '">'
         . htmlspecialchars($s, ENT_QUOTES, 'UTF-8') . '</span>';
}

function expStatusBadge(string $s): string {
    $map = [
        'Ongoing'   => 'badge-info',
        'Completed' => 'badge-success',
        'Paused'    => 'badge-warning',
        'Cancelled' => 'badge-danger',
    ];
    return '<span class="badge ' . ($map[$s] ?? 'badge-secondary') . '">'
         . htmlspecialchars($s, ENT_QUOTES, 'UTF-8') . '</span>';
}

function schedStatusBadge(string $s): string {
    $map = [
        'Scheduled'  => 'badge-info',
        'Done'       => 'badge-success',
        'Cancelled'  => 'badge-danger',
        'In Progress'=> 'badge-warning',
    ];
    return '<span class="badge ' . ($map[$s] ?? 'badge-secondary') . '">'
         . htmlspecialchars($s, ENT_QUOTES, 'UTF-8') . '</span>';
}

function testStatusBadge(string $s): string {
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

// ── Active tab ─────────────────────────────────────────────────────────────
$validTabs = ['lab_tests', 'equipment', 'experiments', 'schedules', 'summary'];
$activeTab = in_array($_GET['tab'] ?? '', $validTabs) ? $_GET['tab'] : 'lab_tests';

// ── CSV Export ─────────────────────────────────────────────────────────────
if (isset($_GET['export'])) {
    $export = $_GET['export'];

    if ($export === 'lab_tests') {
        $stmt = $db->query(
            "SELECT tr.id, tr.request_date, tr.priority, tr.status, tr.sample_date,
                    lt.name AS test_name, lt.code AS test_code, lt.category,
                    u.full_name AS patient_name,
                    doc.full_name AS ordered_by_name,
                    res.result_value, res.unit, res.interpretation, res.is_released,
                    res.result_date, perf.full_name AS performed_by_name
             FROM test_requests tr
             JOIN lab_tests lt ON lt.id = tr.test_id
             JOIN patients p ON p.id = tr.patient_id
             JOIN users u ON u.id = p.user_id
             LEFT JOIN users doc ON doc.id = tr.requested_by
             LEFT JOIN test_results res ON res.request_id = tr.id
             LEFT JOIN users perf ON perf.id = res.performed_by
             ORDER BY tr.created_at DESC"
        );
        $rows = $stmt->fetchAll();

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="lab_tests_report_' . date('Ymd_His') . '.csv"');
        $out = fopen('php://output', 'w');
        fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF)); // UTF-8 BOM
        fputcsv($out, ['ID', 'Request Date', 'Priority', 'Status', 'Sample Date',
                       'Test Name', 'Test Code', 'Category', 'Patient Name',
                       'Ordered By', 'Result Value', 'Unit', 'Interpretation',
                       'Released', 'Result Date', 'Performed By']);
        foreach ($rows as $r) {
            fputcsv($out, [
                $r['id'], $r['request_date'], $r['priority'], $r['status'], $r['sample_date'] ?? '',
                $r['test_name'], $r['test_code'], $r['category'], $r['patient_name'],
                $r['ordered_by_name'] ?? '', $r['result_value'] ?? '', $r['unit'] ?? '',
                $r['interpretation'] ?? '', isset($r['is_released']) ? ($r['is_released'] ? 'Yes' : 'No') : '',
                $r['result_date'] ?? '', $r['performed_by_name'] ?? '',
            ]);
        }
        fclose($out);
        exit;
    }

    if ($export === 'equipment') {
        $rows = $equipmentModel->getAll();
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="equipment_report_' . date('Ymd_His') . '.csv"');
        $out = fopen('php://output', 'w');
        fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
        fputcsv($out, ['ID', 'Name', 'Category', 'Model', 'Serial Number', 'Location',
                       'Status', 'Purchase Date', 'Warranty Expiry',
                       'Last Calibrated', 'Next Calibration', 'Added By', 'Notes']);
        foreach ($rows as $r) {
            fputcsv($out, [
                $r['id'], $r['name'], $r['category'], $r['model'] ?? '', $r['serial_number'] ?? '',
                $r['location'] ?? '', $r['status'], $r['purchase_date'] ?? '',
                $r['warranty_expiry'] ?? '', $r['last_calibrated'] ?? '',
                $r['next_calibration'] ?? '', $r['added_by_name'] ?? '', $r['notes'] ?? '',
            ]);
        }
        fclose($out);
        exit;
    }

    if ($export === 'experiments') {
        $rows = $experimentModel->getAll();
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="experiments_report_' . date('Ymd_His') . '.csv"');
        $out = fopen('php://output', 'w');
        fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
        fputcsv($out, ['ID', 'Title', 'Researcher', 'Status', 'Start Date', 'End Date',
                       'Description', 'Results', 'Notes']);
        foreach ($rows as $r) {
            fputcsv($out, [
                $r['id'], $r['title'], $r['researcher_name'] ?? '', $r['status'],
                $r['start_date'], $r['end_date'] ?? '', $r['description'] ?? '',
                $r['results'] ?? '', $r['notes'] ?? '',
            ]);
        }
        fclose($out);
        exit;
    }

    if ($export === 'schedules') {
        $rows = $scheduleModel->getAll();
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="schedules_report_' . date('Ymd_His') . '.csv"');
        $out = fopen('php://output', 'w');
        fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
        fputcsv($out, ['ID', 'Title', 'Equipment', 'Scheduled Date', 'Start Time',
                       'End Time', 'Purpose', 'Status', 'Booked By', 'Notes']);
        foreach ($rows as $r) {
            fputcsv($out, [
                $r['id'], $r['title'], $r['equipment_name'] ?? '', $r['scheduled_date'],
                $r['start_time'], $r['end_time'], $r['purpose'] ?? '', $r['status'],
                $r['booked_by_name'] ?? '', $r['notes'] ?? '',
            ]);
        }
        fclose($out);
        exit;
    }
}

// ── Fetch data for display ─────────────────────────────────────────────────

// Lab Tests
$labTestRows = [];
try {
    $stmt = $db->query(
        "SELECT tr.id, tr.request_date, tr.priority, tr.status, tr.sample_date,
                lt.name AS test_name, lt.code AS test_code, lt.category,
                u.full_name AS patient_name,
                doc.full_name AS ordered_by_name,
                res.result_value, res.unit, res.interpretation, res.is_released,
                res.result_date, perf.full_name AS performed_by_name
         FROM test_requests tr
         JOIN lab_tests lt ON lt.id = tr.test_id
         JOIN patients p ON p.id = tr.patient_id
         JOIN users u ON u.id = p.user_id
         LEFT JOIN users doc ON doc.id = tr.requested_by
         LEFT JOIN test_results res ON res.request_id = tr.id
         LEFT JOIN users perf ON perf.id = res.performed_by
         ORDER BY tr.created_at DESC"
    );
    $labTestRows = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log('Reports lab_tests query error: ' . $e->getMessage());
}

// Equipment
$equipmentRows  = $equipmentModel->getAll();
$equipByStatus  = $equipmentModel->countByStatus();

// Experiments
$experimentRows = $experimentModel->getAll();
$expByStatus    = $experimentModel->countByStatus();

// Schedules
$scheduleRows   = $scheduleModel->getAll();
$schedByStatus  = [];
try {
    $schedByStatus = $db->query(
        "SELECT status, COUNT(*) AS total FROM lab_schedules GROUP BY status"
    )->fetchAll();
} catch (PDOException $e) {
    error_log('Reports schedules count error: ' . $e->getMessage());
}

// Lab test status counts
$testByStatus = [];
try {
    $testByStatus = $db->query(
        "SELECT status, COUNT(*) AS total FROM test_requests GROUP BY status"
    )->fetchAll();
} catch (PDOException $e) {
    error_log('Reports test_requests count error: ' . $e->getMessage());
}

// ── Summary totals ─────────────────────────────────────────────────────────
$totalLabTests   = count($labTestRows);
$totalEquipment  = count($equipmentRows);
$totalExperiments= count($experimentRows);
$totalSchedules  = count($scheduleRows);

$pageTitle = 'Reports';
?>
<?php require_once __DIR__ . '/../includes/header.php'; ?>

<div class="page-header">
    <h1><i class="fas fa-chart-bar"></i> Reports</h1>
    <div style="display:flex;gap:.5rem;align-items:center;flex-wrap:wrap">
        <button class="btn btn-secondary" onclick="window.print()">
            <i class="fas fa-print"></i> Print
        </button>
        <?php if ($activeTab === 'lab_tests'): ?>
            <a href="?tab=lab_tests&export=lab_tests" class="btn btn-success">
                <i class="fas fa-file-csv"></i> Export CSV
            </a>
        <?php elseif ($activeTab === 'equipment'): ?>
            <a href="?tab=equipment&export=equipment" class="btn btn-success">
                <i class="fas fa-file-csv"></i> Export CSV
            </a>
        <?php elseif ($activeTab === 'experiments'): ?>
            <a href="?tab=experiments&export=experiments" class="btn btn-success">
                <i class="fas fa-file-csv"></i> Export CSV
            </a>
        <?php elseif ($activeTab === 'schedules'): ?>
            <a href="?tab=schedules&export=schedules" class="btn btn-success">
                <i class="fas fa-file-csv"></i> Export CSV
            </a>
        <?php else: ?>
            <span class="btn btn-success" style="opacity:.45;cursor:default">
                <i class="fas fa-file-csv"></i> Export CSV
            </span>
        <?php endif; ?>
    </div>
</div>

<!-- ── Summary Stat Cards ──────────────────────────────────────────────── -->
<div class="stats-grid" style="margin-bottom:1.5rem">
    <div class="stat-card blue">
        <div class="stat-icon"><i class="fas fa-vials"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= $totalLabTests ?></div>
            <div class="stat-label">Lab Test Requests</div>
        </div>
    </div>
    <div class="stat-card green">
        <div class="stat-icon"><i class="fas fa-flask"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= $totalEquipment ?></div>
            <div class="stat-label">Equipment Items</div>
        </div>
    </div>
    <div class="stat-card orange">
        <div class="stat-icon"><i class="fas fa-microscope"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= $totalExperiments ?></div>
            <div class="stat-label">Experiments</div>
        </div>
    </div>
    <div class="stat-card" style="--card-accent:#8b5cf6">
        <div class="stat-icon" style="color:#8b5cf6"><i class="fas fa-calendar-alt"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= $totalSchedules ?></div>
            <div class="stat-label">Schedules</div>
        </div>
    </div>
</div>

<!-- ── Tab Navigation ─────────────────────────────────────────────────── -->
<div class="tab-nav" style="display:flex;gap:.35rem;flex-wrap:wrap;margin-bottom:1.25rem">
    <?php
    $tabs = [
        'lab_tests'   => ['icon' => 'fa-vials',        'label' => 'Lab Tests'],
        'equipment'   => ['icon' => 'fa-flask',         'label' => 'Equipment'],
        'experiments' => ['icon' => 'fa-microscope',    'label' => 'Experiments'],
        'schedules'   => ['icon' => 'fa-calendar-alt',  'label' => 'Schedules'],
        'summary'     => ['icon' => 'fa-chart-pie',     'label' => 'Summary'],
    ];
    foreach ($tabs as $key => $meta):
        $isActive = ($activeTab === $key);
    ?>
    <a href="?tab=<?= $key ?>"
       class="btn <?= $isActive ? 'btn-primary' : 'btn-secondary' ?>"
       style="<?= $isActive ? '' : 'opacity:.8' ?>">
        <i class="fas <?= $meta['icon'] ?>"></i>
        <?= $meta['label'] ?>
    </a>
    <?php endforeach; ?>
</div>

<!-- ════════════════════════════════════════════════════════════════════════
     TAB: LAB TESTS
     ════════════════════════════════════════════════════════════════════════ -->
<?php if ($activeTab === 'lab_tests'): ?>
<div class="card">
    <div class="card-header">
        <h2><i class="fas fa-vials"></i> Lab Test Requests Report</h2>
        <div style="display:flex;gap:.5rem;align-items:center">
            <span style="color:var(--muted);font-size:.85rem"><?= $totalLabTests ?> record(s)</span>
            <a href="?tab=lab_tests&export=lab_tests" class="btn btn-sm btn-success">
                <i class="fas fa-file-csv"></i> Export CSV
            </a>
        </div>
    </div>
    <div class="filter-bar">
        <input type="text" id="labTestSearch" placeholder="Search by patient, test, doctor, technician...">
        <select id="labTestStatusFilter">
            <option value="">All Statuses</option>
            <option value="pending">Pending</option>
            <option value="sample collected">Sample Collected</option>
            <option value="processing">Processing</option>
            <option value="completed">Completed</option>
            <option value="cancelled">Cancelled</option>
        </select>
    </div>
    <?php if (empty($labTestRows)): ?>
        <div class="empty-state">
            <i class="fas fa-vials"></i>
            <p>No lab test requests found.</p>
        </div>
    <?php else: ?>
    <div class="table-responsive">
        <table id="labTestTable">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Patient</th>
                    <th>Test</th>
                    <th>Category</th>
                    <th>Ordered By</th>
                    <th>Performed By</th>
                    <th>Priority</th>
                    <th>Status</th>
                    <th>Result</th>
                    <th>Request Date</th>
                    <th>Result Date</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($labTestRows as $i => $row): ?>
                <tr>
                    <td style="color:var(--muted);font-size:.82rem"><?= $i + 1 ?></td>
                    <td>
                        <strong><?= htmlspecialchars($row['patient_name'] ?? '—', ENT_QUOTES, 'UTF-8') ?></strong>
                    </td>
                    <td>
                        <span title="<?= htmlspecialchars($row['test_code'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars($row['test_name'] ?? '—', ENT_QUOTES, 'UTF-8') ?>
                        </span>
                        <?php if (!empty($row['test_code'])): ?>
                            <br><small style="color:var(--muted)"><?= htmlspecialchars($row['test_code'], ENT_QUOTES, 'UTF-8') ?></small>
                        <?php endif; ?>
                    </td>
                    <td><?= htmlspecialchars($row['category'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($row['ordered_by_name'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($row['performed_by_name'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                    <td>
                        <?php
                        $prio = $row['priority'] ?? '';
                        $prioCls = match($prio) {
                            'Urgent'   => 'badge-danger',
                            'High'     => 'badge-warning',
                            'Normal'   => 'badge-info',
                            default    => 'badge-secondary',
                        };
                        ?>
                        <?php if ($prio): ?>
                            <span class="badge <?= $prioCls ?>"><?= htmlspecialchars($prio, ENT_QUOTES, 'UTF-8') ?></span>
                        <?php else: ?>
                            <span style="color:var(--muted)">—</span>
                        <?php endif; ?>
                    </td>
                    <td><?= testStatusBadge($row['status'] ?? '') ?></td>
                    <td>
                        <?php if (!empty($row['result_value'])): ?>
                            <span>
                                <?= htmlspecialchars($row['result_value'], ENT_QUOTES, 'UTF-8') ?>
                                <?php if (!empty($row['unit'])): ?>
                                    <small style="color:var(--muted)"><?= htmlspecialchars($row['unit'], ENT_QUOTES, 'UTF-8') ?></small>
                                <?php endif; ?>
                            </span>
                            <?php if (!empty($row['interpretation'])): ?>
                                <br><small style="color:var(--muted)"><?= htmlspecialchars($row['interpretation'], ENT_QUOTES, 'UTF-8') ?></small>
                            <?php endif; ?>
                        <?php else: ?>
                            <span style="color:var(--muted)">—</span>
                        <?php endif; ?>
                    </td>
                    <td style="white-space:nowrap;font-size:.83rem">
                        <?= !empty($row['request_date']) ? htmlspecialchars(date('M j, Y', strtotime($row['request_date'])), ENT_QUOTES, 'UTF-8') : '—' ?>
                    </td>
                    <td style="white-space:nowrap;font-size:.83rem">
                        <?= !empty($row['result_date']) ? htmlspecialchars(date('M j, Y', strtotime($row['result_date'])), ENT_QUOTES, 'UTF-8') : '—' ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<!-- ════════════════════════════════════════════════════════════════════════
     TAB: EQUIPMENT
     ════════════════════════════════════════════════════════════════════════ -->
<?php if ($activeTab === 'equipment'): ?>
<div class="card">
    <div class="card-header">
        <h2><i class="fas fa-flask"></i> Equipment Report</h2>
        <div style="display:flex;gap:.5rem;align-items:center">
            <span style="color:var(--muted);font-size:.85rem"><?= $totalEquipment ?> record(s)</span>
            <a href="?tab=equipment&export=equipment" class="btn btn-sm btn-success">
                <i class="fas fa-file-csv"></i> Export CSV
            </a>
        </div>
    </div>
    <div class="filter-bar">
        <input type="text" id="equipSearch" placeholder="Search equipment...">
        <select id="equipStatusFilter">
            <option value="">All Statuses</option>
            <option value="available">Available</option>
            <option value="in use">In Use</option>
            <option value="maintenance">Maintenance</option>
            <option value="retired">Retired</option>
        </select>
    </div>
    <?php if (empty($equipmentRows)): ?>
        <div class="empty-state">
            <i class="fas fa-flask"></i>
            <p>No equipment records found.</p>
        </div>
    <?php else: ?>
    <div class="table-responsive">
        <table id="equipTable">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Name</th>
                    <th>Category</th>
                    <th>Model</th>
                    <th>Serial No.</th>
                    <th>Location</th>
                    <th>Status</th>
                    <th>Purchase Date</th>
                    <th>Warranty Expiry</th>
                    <th>Next Calibration</th>
                    <th>Added By</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($equipmentRows as $i => $eq): ?>
                <tr>
                    <td style="color:var(--muted);font-size:.82rem"><?= $i + 1 ?></td>
                    <td>
                        <a href="<?= BASE_URL ?>/pages/view_equipment.php?id=<?= (int)$eq['id'] ?>">
                            <strong><?= htmlspecialchars($eq['name'], ENT_QUOTES, 'UTF-8') ?></strong>
                        </a>
                    </td>
                    <td><?= htmlspecialchars($eq['category'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($eq['model'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                    <td style="font-size:.82rem;color:var(--muted)"><?= htmlspecialchars($eq['serial_number'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($eq['location'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= eqStatusBadge($eq['status']) ?></td>
                    <td style="font-size:.83rem">
                        <?= !empty($eq['purchase_date']) ? htmlspecialchars(date('M j, Y', strtotime($eq['purchase_date'])), ENT_QUOTES, 'UTF-8') : '—' ?>
                    </td>
                    <td style="font-size:.83rem">
                        <?php if (!empty($eq['warranty_expiry'])): ?>
                            <?php $wExp = strtotime($eq['warranty_expiry']); ?>
                            <span style="<?= $wExp < time() ? 'color:var(--danger)' : '' ?>">
                                <?= htmlspecialchars(date('M j, Y', $wExp), ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        <?php else: ?>
                            <span style="color:var(--muted)">—</span>
                        <?php endif; ?>
                    </td>
                    <td style="font-size:.83rem">
                        <?php if (!empty($eq['next_calibration'])): ?>
                            <?php $nCal = strtotime($eq['next_calibration']); ?>
                            <span style="<?= $nCal < time() ? 'color:var(--danger)' : '' ?>">
                                <?= htmlspecialchars(date('M j, Y', $nCal), ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        <?php else: ?>
                            <span style="color:var(--muted)">—</span>
                        <?php endif; ?>
                    </td>
                    <td><?= htmlspecialchars($eq['added_by_name'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<!-- ════════════════════════════════════════════════════════════════════════
     TAB: EXPERIMENTS
     ════════════════════════════════════════════════════════════════════════ -->
<?php if ($activeTab === 'experiments'): ?>
<div class="card">
    <div class="card-header">
        <h2><i class="fas fa-microscope"></i> Experiments Report</h2>
        <div style="display:flex;gap:.5rem;align-items:center">
            <span style="color:var(--muted);font-size:.85rem"><?= $totalExperiments ?> record(s)</span>
            <a href="?tab=experiments&export=experiments" class="btn btn-sm btn-success">
                <i class="fas fa-file-csv"></i> Export CSV
            </a>
        </div>
    </div>
    <div class="filter-bar">
        <input type="text" id="expSearch" placeholder="Search experiments...">
        <select id="expStatusFilter">
            <option value="">All Statuses</option>
            <option value="ongoing">Ongoing</option>
            <option value="completed">Completed</option>
            <option value="paused">Paused</option>
            <option value="cancelled">Cancelled</option>
        </select>
    </div>
    <?php if (empty($experimentRows)): ?>
        <div class="empty-state">
            <i class="fas fa-microscope"></i>
            <p>No experiment records found.</p>
        </div>
    <?php else: ?>
    <div class="table-responsive">
        <table id="expTable">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Title</th>
                    <th>Researcher</th>
                    <th>Status</th>
                    <th>Start Date</th>
                    <th>End Date</th>
                    <th>Description</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($experimentRows as $i => $exp): ?>
                <tr>
                    <td style="color:var(--muted);font-size:.82rem"><?= $i + 1 ?></td>
                    <td>
                        <a href="<?= BASE_URL ?>/pages/view_experiment.php?id=<?= (int)$exp['id'] ?>">
                            <strong><?= htmlspecialchars($exp['title'], ENT_QUOTES, 'UTF-8') ?></strong>
                        </a>
                    </td>
                    <td><?= htmlspecialchars($exp['researcher_name'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= expStatusBadge($exp['status']) ?></td>
                    <td style="font-size:.83rem">
                        <?= !empty($exp['start_date']) ? htmlspecialchars(date('M j, Y', strtotime($exp['start_date'])), ENT_QUOTES, 'UTF-8') : '—' ?>
                    </td>
                    <td style="font-size:.83rem">
                        <?= !empty($exp['end_date']) ? htmlspecialchars(date('M j, Y', strtotime($exp['end_date'])), ENT_QUOTES, 'UTF-8') : '<span style="color:var(--muted)">Ongoing</span>' ?>
                    </td>
                    <td style="max-width:260px;font-size:.83rem;color:var(--muted)">
                        <?php $desc = $exp['description'] ?? ''; ?>
                        <?= htmlspecialchars(mb_strlen($desc) > 80 ? mb_substr($desc, 0, 80) . '…' : $desc, ENT_QUOTES, 'UTF-8') ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<!-- ════════════════════════════════════════════════════════════════════════
     TAB: SCHEDULES
     ════════════════════════════════════════════════════════════════════════ -->
<?php if ($activeTab === 'schedules'): ?>
<div class="card">
    <div class="card-header">
        <h2><i class="fas fa-calendar-alt"></i> Schedules Report</h2>
        <div style="display:flex;gap:.5rem;align-items:center">
            <span style="color:var(--muted);font-size:.85rem"><?= $totalSchedules ?> record(s)</span>
            <a href="?tab=schedules&export=schedules" class="btn btn-sm btn-success">
                <i class="fas fa-file-csv"></i> Export CSV
            </a>
        </div>
    </div>
    <div class="filter-bar">
        <input type="text" id="schedSearch" placeholder="Search schedules...">
        <select id="schedStatusFilter">
            <option value="">All Statuses</option>
            <option value="scheduled">Scheduled</option>
            <option value="done">Done</option>
            <option value="cancelled">Cancelled</option>
            <option value="in progress">In Progress</option>
        </select>
    </div>
    <?php if (empty($scheduleRows)): ?>
        <div class="empty-state">
            <i class="fas fa-calendar-alt"></i>
            <p>No schedule records found.</p>
        </div>
    <?php else: ?>
    <div class="table-responsive">
        <table id="schedTable">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Title</th>
                    <th>Equipment</th>
                    <th>Date</th>
                    <th>Time</th>
                    <th>Purpose</th>
                    <th>Status</th>
                    <th>Booked By</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($scheduleRows as $i => $sched): ?>
                <tr>
                    <td style="color:var(--muted);font-size:.82rem"><?= $i + 1 ?></td>
                    <td><strong><?= htmlspecialchars($sched['title'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                    <td><?= htmlspecialchars($sched['equipment_name'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                    <td style="white-space:nowrap;font-size:.83rem">
                        <?= !empty($sched['scheduled_date']) ? htmlspecialchars(date('M j, Y', strtotime($sched['scheduled_date'])), ENT_QUOTES, 'UTF-8') : '—' ?>
                    </td>
                    <td style="white-space:nowrap;font-size:.83rem">
                        <?php
                        $st = !empty($sched['start_time']) ? date('g:i A', strtotime($sched['start_time'])) : '—';
                        $et = !empty($sched['end_time'])   ? date('g:i A', strtotime($sched['end_time']))   : '—';
                        echo htmlspecialchars($st . ' – ' . $et, ENT_QUOTES, 'UTF-8');
                        ?>
                    </td>
                    <td style="max-width:200px;font-size:.83rem;color:var(--muted)">
                        <?php $purp = $sched['purpose'] ?? ''; ?>
                        <?= htmlspecialchars(mb_strlen($purp) > 60 ? mb_substr($purp, 0, 60) . '…' : $purp, ENT_QUOTES, 'UTF-8') ?>
                    </td>
                    <td><?= schedStatusBadge($sched['status']) ?></td>
                    <td><?= htmlspecialchars($sched['booked_by_name'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<!-- ════════════════════════════════════════════════════════════════════════
     TAB: SUMMARY
     ════════════════════════════════════════════════════════════════════════ -->
<?php if ($activeTab === 'summary'): ?>

<div class="dashboard-grid">

    <!-- Lab Tests by Status -->
    <div class="card">
        <div class="card-header">
            <h2><i class="fas fa-vials"></i> Lab Tests by Status</h2>
            <a href="?tab=lab_tests&export=lab_tests" class="btn btn-sm btn-success">
                <i class="fas fa-file-csv"></i> Export
            </a>
        </div>
        <?php if (empty($testByStatus)): ?>
            <div class="empty-state"><i class="fas fa-vials"></i><p>No data available.</p></div>
        <?php else: ?>
        <div class="table-responsive">
            <table>
                <thead><tr><th>Status</th><th>Count</th></tr></thead>
                <tbody>
                <?php
                $testTotal = array_sum(array_column($testByStatus, 'total'));
                foreach ($testByStatus as $row):
                ?>
                    <tr>
                        <td><?= testStatusBadge($row['status']) ?></td>
                        <td>
                            <strong><?= (int)$row['total'] ?></strong>
                            <small style="color:var(--muted);margin-left:.4rem">
                                (<?= $testTotal > 0 ? round($row['total'] / $testTotal * 100, 1) : 0 ?>%)
                            </small>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr style="font-weight:600;border-top:2px solid var(--border)">
                        <td>Total</td>
                        <td><?= $testTotal ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>
        <?php endif; ?>
    </div>

    <!-- Equipment by Status -->
    <div class="card">
        <div class="card-header">
            <h2><i class="fas fa-flask"></i> Equipment by Status</h2>
            <a href="?tab=equipment&export=equipment" class="btn btn-sm btn-success">
                <i class="fas fa-file-csv"></i> Export
            </a>
        </div>
        <?php if (empty($equipByStatus)): ?>
            <div class="empty-state"><i class="fas fa-flask"></i><p>No data available.</p></div>
        <?php else: ?>
        <div class="table-responsive">
            <table>
                <thead><tr><th>Status</th><th>Count</th></tr></thead>
                <tbody>
                <?php
                $eqTotal = array_sum(array_column($equipByStatus, 'total'));
                foreach ($equipByStatus as $row):
                ?>
                    <tr>
                        <td><?= eqStatusBadge($row['status']) ?></td>
                        <td>
                            <strong><?= (int)$row['total'] ?></strong>
                            <small style="color:var(--muted);margin-left:.4rem">
                                (<?= $eqTotal > 0 ? round($row['total'] / $eqTotal * 100, 1) : 0 ?>%)
                            </small>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr style="font-weight:600;border-top:2px solid var(--border)">
                        <td>Total</td>
                        <td><?= $eqTotal ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>
        <?php endif; ?>
    </div>

    <!-- Experiments by Status -->
    <div class="card">
        <div class="card-header">
            <h2><i class="fas fa-microscope"></i> Experiments by Status</h2>
            <a href="?tab=experiments&export=experiments" class="btn btn-sm btn-success">
                <i class="fas fa-file-csv"></i> Export
            </a>
        </div>
        <?php if (empty($expByStatus)): ?>
            <div class="empty-state"><i class="fas fa-microscope"></i><p>No data available.</p></div>
        <?php else: ?>
        <div class="table-responsive">
            <table>
                <thead><tr><th>Status</th><th>Count</th></tr></thead>
                <tbody>
                <?php
                $expTotal = array_sum(array_column($expByStatus, 'total'));
                foreach ($expByStatus as $row):
                ?>
                    <tr>
                        <td><?= expStatusBadge($row['status']) ?></td>
                        <td>
                            <strong><?= (int)$row['total'] ?></strong>
                            <small style="color:var(--muted);margin-left:.4rem">
                                (<?= $expTotal > 0 ? round($row['total'] / $expTotal * 100, 1) : 0 ?>%)
                            </small>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr style="font-weight:600;border-top:2px solid var(--border)">
                        <td>Total</td>
                        <td><?= $expTotal ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>
        <?php endif; ?>
    </div>

    <!-- Schedules by Status -->
    <div class="card">
        <div class="card-header">
            <h2><i class="fas fa-calendar-alt"></i> Schedules by Status</h2>
            <a href="?tab=schedules&export=schedules" class="btn btn-sm btn-success">
                <i class="fas fa-file-csv"></i> Export
            </a>
        </div>
        <?php if (empty($schedByStatus)): ?>
            <div class="empty-state"><i class="fas fa-calendar-alt"></i><p>No data available.</p></div>
        <?php else: ?>
        <div class="table-responsive">
            <table>
                <thead><tr><th>Status</th><th>Count</th></tr></thead>
                <tbody>
                <?php
                $schTotal = array_sum(array_column($schedByStatus, 'total'));
                foreach ($schedByStatus as $row):
                ?>
                    <tr>
                        <td><?= schedStatusBadge($row['status']) ?></td>
                        <td>
                            <strong><?= (int)$row['total'] ?></strong>
                            <small style="color:var(--muted);margin-left:.4rem">
                                (<?= $schTotal > 0 ? round($row['total'] / $schTotal * 100, 1) : 0 ?>%)
                            </small>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr style="font-weight:600;border-top:2px solid var(--border)">
                        <td>Total</td>
                        <td><?= $schTotal ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>
        <?php endif; ?>
    </div>

    <!-- Overall Totals -->
    <div class="card" style="grid-column: 1 / -1">
        <div class="card-header">
            <h2><i class="fas fa-chart-bar"></i> Overall System Summary</h2>
            <span style="color:var(--muted);font-size:.85rem">Generated: <?= date('M j, Y g:i A') ?></span>
        </div>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Category</th>
                        <th>Total Records</th>
                        <th>Quick Link</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><i class="fas fa-vials" style="color:var(--primary);margin-right:.4rem"></i> Lab Test Requests</td>
                        <td><strong><?= $totalLabTests ?></strong></td>
                        <td><a href="?tab=lab_tests" class="btn btn-sm btn-secondary">View Report</a></td>
                    </tr>
                    <tr>
                        <td><i class="fas fa-flask" style="color:var(--success);margin-right:.4rem"></i> Equipment</td>
                        <td><strong><?= $totalEquipment ?></strong></td>
                        <td><a href="?tab=equipment" class="btn btn-sm btn-secondary">View Report</a></td>
                    </tr>
                    <tr>
                        <td><i class="fas fa-microscope" style="color:var(--warning);margin-right:.4rem"></i> Experiments</td>
                        <td><strong><?= $totalExperiments ?></strong></td>
                        <td><a href="?tab=experiments" class="btn btn-sm btn-secondary">View Report</a></td>
                    </tr>
                    <tr>
                        <td><i class="fas fa-calendar-alt" style="color:#8b5cf6;margin-right:.4rem"></i> Schedules</td>
                        <td><strong><?= $totalSchedules ?></strong></td>
                        <td><a href="?tab=schedules" class="btn btn-sm btn-secondary">View Report</a></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

</div>
<?php endif; ?>

<!-- ── Print styles ────────────────────────────────────────────────────── -->
<style>
/* Tab nav active state */
.tab-nav a.btn-primary {
    pointer-events: none;
}

/* Expired dates */
.date-expired {
    color: var(--danger);
    font-weight: 600;
}

/* Summary tfoot */
tfoot td {
    background: var(--bg-alt, #f8fafc);
}

@media print {
    .topbar,
    .sidebar-overlay,
    #appSidebar,
    .tab-nav,
    .filter-bar,
    .page-header .btn,
    .card-header .btn,
    .stats-grid .stat-card,
    .site-footer {
        display: none !important;
    }
    .page-wrapper {
        padding: 0 !important;
    }
    .main-content {
        padding: 0 !important;
    }
    .card {
        box-shadow: none !important;
        border: 1px solid #ddd !important;
        break-inside: avoid;
    }
    table {
        font-size: 11px !important;
    }
    .badge {
        border: 1px solid #999 !important;
        background: transparent !important;
        color: #000 !important;
    }
    body::before {
        content: "MedLab — Tibebe Ghion Specialized Hospital | Report generated: <?= date('M j, Y g:i A') ?>";
        display: block;
        font-size: 12px;
        color: #555;
        margin-bottom: 1rem;
        border-bottom: 1px solid #ccc;
        padding-bottom: .5rem;
    }
}
</style>

<script>
// ── Generic table search + status filter ──────────────────────────────────
function wireTableFilter(searchId, filterId, tableId) {
    const searchEl = document.getElementById(searchId);
    const filterEl = document.getElementById(filterId);
    const table    = document.getElementById(tableId);
    if (!table) return;

    function applyFilter() {
        const q   = (searchEl ? searchEl.value.toLowerCase() : '');
        const sel = (filterEl ? filterEl.value.toLowerCase() : '');
        const rows = table.querySelectorAll('tbody tr');
        rows.forEach(function(row) {
            const text   = row.textContent.toLowerCase();
            const matchQ = !q   || text.includes(q);
            const matchS = !sel || text.includes(sel);
            row.style.display = (matchQ && matchS) ? '' : 'none';
        });
    }

    if (searchEl) searchEl.addEventListener('input',  applyFilter);
    if (filterEl) filterEl.addEventListener('change', applyFilter);
}

document.addEventListener('DOMContentLoaded', function () {
    wireTableFilter('labTestSearch',    'labTestStatusFilter', 'labTestTable');
    wireTableFilter('equipSearch',      'equipStatusFilter',   'equipTable');
    wireTableFilter('expSearch',        'expStatusFilter',     'expTable');
    wireTableFilter('schedSearch',      'schedStatusFilter',   'schedTable');
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
