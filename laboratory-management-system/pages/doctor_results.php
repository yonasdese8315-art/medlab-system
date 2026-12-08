<?php
/**
 * Doctor — View Lab Results
 * Accessible by: Doctor, Admin
 */
require_once __DIR__ . '/../includes/auth_check.php';
$auth = new AuthController();
$auth->requireRole('Doctor', 'Admin');

require_once __DIR__ . '/../models/AuditLog.php';

$db     = getDB();
$userId = (int)$_SESSION['user_id'];

/* ── Filters ──────────────────────────────────────────────────────── */
$filterStatus = $_GET['status'] ?? '';
$filterPatient = trim($_GET['patient'] ?? '');

/* ── Fetch all orders by this doctor with results ─────────────────── */
$sql = "SELECT tr.id, tr.request_date, tr.priority, tr.status, tr.notes AS doctor_notes,
               lt.name AS test_name, lt.code AS test_code, lt.category, lt.normal_range AS test_normal_range, lt.unit AS test_unit,
               u.full_name AS patient_name, u.username AS patient_username,
               res.result_value, res.unit AS result_unit, res.normal_range AS result_normal_range,
               res.interpretation, res.remarks, res.is_released,
               res.result_date, res.released_at,
               perf.full_name AS performed_by_name
        FROM test_requests tr
        JOIN lab_tests lt  ON lt.id  = tr.test_id
        JOIN patients p    ON p.id   = tr.patient_id
        JOIN users u       ON u.id   = p.user_id
        LEFT JOIN test_results res  ON res.request_id = tr.id
        LEFT JOIN users perf        ON perf.id = res.performed_by
        WHERE tr.requested_by = :uid";

$params = [':uid' => $userId];

if ($filterStatus) {
    $sql .= " AND tr.status = :status";
    $params[':status'] = $filterStatus;
}
if ($filterPatient) {
    $sql .= " AND (u.full_name LIKE :pat OR u.username LIKE :pat2)";
    $params[':pat']  = '%' . $filterPatient . '%';
    $params[':pat2'] = '%' . $filterPatient . '%';
}

$sql .= " ORDER BY tr.created_at DESC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

/* ── Counts ───────────────────────────────────────────────────────── */
$allStmt = $db->prepare("SELECT status FROM test_requests WHERE requested_by = :uid");
$allStmt->execute([':uid' => $userId]);
$allStatuses = $allStmt->fetchAll(PDO::FETCH_COLUMN);
$counts = ['Pending'=>0,'Sample Collected'=>0,'Processing'=>0,'Completed'=>0,'Cancelled'=>0];
foreach ($allStatuses as $s) {
    if (isset($counts[$s])) $counts[$s]++;
}

$pageTitle = 'Lab Results';

function resBadge(string $s): string {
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
    <h1><i class="fas fa-file-medical-alt"></i> Lab Results</h1>
    <a href="<?= BASE_URL ?>/pages/doctor_order_test.php" class="btn btn-primary">
        <i class="fas fa-plus"></i> New Order
    </a>
</div>

<!-- Stat Cards -->
<div class="stats-grid" style="grid-template-columns:repeat(auto-fit,minmax(160px,1fr));margin-bottom:1.5rem">
<?php
$statDef = [
    'Pending'          => ['orange','fa-hourglass-half'],
    'Sample Collected' => ['blue',  'fa-tint'],
    'Processing'       => ['blue',  'fa-spinner'],
    'Completed'        => ['green', 'fa-check-circle'],
    'Cancelled'        => ['red',   'fa-times-circle'],
];
foreach ($statDef as $status => [$color, $icon]):
?>
    <a href="?status=<?= urlencode($status) ?>" style="text-decoration:none">
        <div class="stat-card <?= $color ?>" style="cursor:pointer;<?= $filterStatus===$status?'border-width:3px':'' ?>">
            <div class="stat-icon"><i class="fas <?= $icon ?>"></i></div>
            <div class="stat-info">
                <div class="stat-value"><?= $counts[$status] ?></div>
                <div class="stat-label"><?= $status ?></div>
            </div>
        </div>
    </a>
<?php endforeach; ?>
</div>

<!-- Filter Bar -->
<div class="filter-bar">
    <form method="GET" style="display:flex;gap:.75rem;flex-wrap:wrap;width:100%">
        <input type="text" name="patient" placeholder="Search patient name..."
               value="<?= htmlspecialchars($filterPatient, ENT_QUOTES, 'UTF-8') ?>"
               style="flex:1;min-width:200px">
        <select name="status">
            <option value="">All Statuses</option>
            <?php foreach (array_keys($counts) as $s): ?>
            <option value="<?= $s ?>" <?= $filterStatus === $s ? 'selected' : '' ?>><?= $s ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-search"></i> Filter</button>
        <?php if ($filterStatus || $filterPatient): ?>
        <a href="doctor_results.php" class="btn btn-secondary btn-sm"><i class="fas fa-times"></i> Clear</a>
        <?php endif; ?>
    </form>
</div>

<div class="card">
    <div class="card-header">
        <h2><i class="fas fa-list"></i>
            <?= $filterStatus ? htmlspecialchars($filterStatus, ENT_QUOTES, 'UTF-8') . ' Orders' : 'All My Lab Orders' ?>
        </h2>
        <span style="color:var(--muted);font-size:.85rem"><?= count($orders) ?> record(s)</span>
    </div>

    <?php if (empty($orders)): ?>
        <div class="empty-state">
            <i class="fas fa-file-medical-alt"></i>
            <p>No orders found<?= $filterStatus ? ' with status "'.htmlspecialchars($filterStatus, ENT_QUOTES, 'UTF-8').'"' : '' ?>.</p>
        </div>
    <?php else: ?>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Patient</th>
                    <th>Test</th>
                    <th>Priority</th>
                    <th>Ordered</th>
                    <th>Status</th>
                    <th>Result</th>
                    <th>Interpretation</th>
                    <th>Performed By</th>
                    <th>Result Date</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($orders as $i => $r):
                $pc = ['Routine'=>'badge-secondary','Urgent'=>'badge-warning','STAT'=>'badge-danger'];
            ?>
                <tr>
                    <td style="color:var(--muted);font-size:.8rem"><?= $i + 1 ?></td>
                    <td><strong><?= htmlspecialchars($r['patient_name'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                    <td>
                        <?= htmlspecialchars($r['test_name'], ENT_QUOTES, 'UTF-8') ?>
                        <code style="font-size:.7rem;background:#f1f5f9;padding:.1rem .3rem;border-radius:3px;margin-left:.3rem">
                            <?= htmlspecialchars($r['test_code'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                        </code>
                    </td>
                    <td><span class="badge <?= $pc[$r['priority']] ?? 'badge-secondary' ?>"><?= $r['priority'] ?></span></td>
                    <td style="font-size:.82rem;color:var(--muted)"><?= date('M j, Y', strtotime($r['request_date'])) ?></td>
                    <td><?= resBadge($r['status']) ?></td>
                    <td>
                        <?php if (!empty($r['result_value'])): ?>
                            <strong><?= htmlspecialchars($r['result_value'], ENT_QUOTES, 'UTF-8') ?></strong>
                            <?php if (!empty($r['result_unit'])): ?>
                                <small style="color:var(--muted)"><?= htmlspecialchars($r['result_unit'], ENT_QUOTES, 'UTF-8') ?></small>
                            <?php endif; ?>
                            <?php if (!empty($r['result_normal_range'])): ?>
                                <div style="font-size:.72rem;color:var(--muted)">Normal: <?= htmlspecialchars($r['result_normal_range'], ENT_QUOTES, 'UTF-8') ?></div>
                            <?php endif; ?>
                        <?php else: ?>
                            <span style="color:var(--muted);font-size:.8rem">—</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if (!empty($r['interpretation'])): ?>
                            <?= interpBadge($r['interpretation']) ?>
                        <?php else: ?>
                            <span style="color:var(--muted);font-size:.8rem">—</span>
                        <?php endif; ?>
                    </td>
                    <td style="font-size:.82rem;color:var(--muted)">
                        <?= htmlspecialchars($r['performed_by_name'] ?? '—', ENT_QUOTES, 'UTF-8') ?>
                    </td>
                    <td style="font-size:.82rem;color:var(--muted)">
                        <?= !empty($r['result_date']) ? date('M j, Y', strtotime($r['result_date'])) : '—' ?>
                    </td>
                </tr>
                <?php if (!empty($r['remarks'])): ?>
                <tr style="background:#f8fafc">
                    <td colspan="10" style="font-size:.8rem;color:var(--muted);padding:.4rem 1rem .6rem 2.5rem">
                        <i class="fas fa-comment-medical" style="color:var(--primary)"></i>
                        <strong>Remarks:</strong> <?= htmlspecialchars($r['remarks'], ENT_QUOTES, 'UTF-8') ?>
                    </td>
                </tr>
                <?php endif; ?>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
