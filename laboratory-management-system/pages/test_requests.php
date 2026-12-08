<?php
/**
 * Test Requests Management
 * Accessible by: Admin, Technician
 */
require_once __DIR__ . '/../includes/auth_check.php';
$auth = new AuthController();
$auth->requireRole('Admin', 'Technician');

require_once __DIR__ . '/../models/Patient.php';
require_once __DIR__ . '/../models/AuditLog.php';

$patientModel = new Patient();
$auditModel   = new AuditLog();
$userId       = (int)$_SESSION['user_id'];

$message = '';
$msgType = 'success';

/* ── POST ─────────────────────────────────────────────────────────────── */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';

    if ($action === 'update_status' && isset($_POST['id'])) {
        $id        = (int)$_POST['id'];
        $newStatus = $_POST['status'] ?? '';
        $valid     = ['Pending','Sample Collected','Processing','Completed','Cancelled'];
        if (!in_array($newStatus, $valid, true)) {
            $message = 'Invalid status.';
            $msgType = 'danger';
        } else {
            $sampleDate = ($newStatus === 'Sample Collected') ? date('Y-m-d') : null;
            $patientModel->updateRequestStatus($id, $newStatus, $sampleDate);
            $auditModel->log('update', 'test_requests', $id, "Status updated to: {$newStatus}");
            $message = "Request #{$id} status updated to <strong>{$newStatus}</strong>.";
        }

    } elseif ($action === 'save_result' && isset($_POST['request_id'])) {
        $rid       = (int)$_POST['request_id'];
        $resultVal = trim($_POST['result_value'] ?? '');
        $isRelease = isset($_POST['release_now']) ? 1 : 0;
        if (!$resultVal) {
            $message = 'Result value is required.';
            $msgType = 'danger';
        } else {
            $patientModel->saveResult([
                'request_id'     => $rid,
                'result_value'   => $resultVal,
                'unit'           => trim($_POST['unit']          ?? ''),
                'normal_range'   => trim($_POST['normal_range']  ?? ''),
                'interpretation' => $_POST['interpretation']     ?? 'Normal',
                'remarks'        => trim($_POST['remarks']       ?? ''),
                'performed_by'   => $userId,
                'result_date'    => date('Y-m-d H:i:s'),
                'is_released'    => $isRelease,
            ]);
            $auditModel->log('create', 'test_results', $rid,
                $isRelease ? 'Result entered and released to patient' : 'Result entered (not yet released)');
            $message = $isRelease
                ? 'Result saved and <strong>released to patient</strong> successfully.'
                : 'Result saved. Patient cannot see it yet — click "Release" when ready.';
        }

    } elseif ($action === 'release_result' && isset($_POST['request_id'])) {
        $rid      = (int)$_POST['request_id'];
        $existing = $patientModel->getResultByRequestId($rid);
        if (!$existing) {
            $message = 'No result found to release. Please enter the result first.';
            $msgType = 'danger';
        } else {
            $patientModel->saveResult(array_merge((array)$existing, [
                'request_id'   => $rid,
                'is_released'  => 1,
                'performed_by' => $existing['performed_by'] ?? $userId,
            ]));
            $auditModel->log('update', 'test_results', $rid, 'Result released to patient');
            $message = 'Result <strong>released to patient</strong> successfully.';
        }

    } elseif ($action === 'cancel_request' && isset($_POST['id'])) {
        $id = (int)$_POST['id'];
        $patientModel->updateRequestStatus($id, 'Cancelled');
        $auditModel->log('update', 'test_requests', $id, 'Request cancelled');
        $message = "Request #{$id} has been cancelled.";
    }
}

/* ── Filters ──────────────────────────────────────────────────────────── */
$filterStatus   = $_GET['status']   ?? '';
$filterPriority = $_GET['priority'] ?? '';

$allRequests = $patientModel->getAllRequests();
if ($filterStatus)   $allRequests = array_values(array_filter($allRequests, fn($r) => $r['status']   === $filterStatus));
if ($filterPriority) $allRequests = array_values(array_filter($allRequests, fn($r) => $r['priority'] === $filterPriority));

/* ── Counts ───────────────────────────────────────────────────────────── */
$allForCount = $patientModel->getAllRequests();
$counts = ['Pending'=>0,'Sample Collected'=>0,'Processing'=>0,'Completed'=>0,'Cancelled'=>0];
foreach ($allForCount as $r) {
    if (isset($counts[$r['status']])) $counts[$r['status']]++;
}

/* ── Detail view ──────────────────────────────────────────────────────── */
$viewRequest = null;
$viewResult  = null;
if (isset($_GET['view'])) {
    $viewRequest = $patientModel->getRequestById((int)$_GET['view']);
    if ($viewRequest) {
        $viewResult = $patientModel->getResultByRequestId((int)$_GET['view']);
    }
}

$pageTitle = 'Test Requests';

function reqStatusBadge(string $s): string {
    $map = ['Pending'=>'badge-warning','Sample Collected'=>'badge-info','Processing'=>'badge-info','Completed'=>'badge-success','Cancelled'=>'badge-danger'];
    return '<span class="badge '.($map[$s]??'badge-secondary').'">'.htmlspecialchars($s,ENT_QUOTES,'UTF-8').'</span>';
}
function priorityBadge(string $p): string {
    $map = ['Routine'=>'badge-secondary','Urgent'=>'badge-warning','STAT'=>'badge-danger'];
    return '<span class="badge '.($map[$p]??'badge-secondary').'">'.htmlspecialchars($p,ENT_QUOTES,'UTF-8').'</span>';
}
function interpBadge(string $s): string {
    $map = ['Normal'=>'badge-success','Abnormal Low'=>'badge-warning','Abnormal High'=>'badge-danger','Critical'=>'badge-danger'];
    return '<span class="badge '.($map[$s]??'badge-secondary').'">'.htmlspecialchars($s,ENT_QUOTES,'UTF-8').'</span>';
}
?>
<?php require_once __DIR__ . '/../includes/header.php'; ?>

<div class="page-header">
    <h1><i class="fas fa-vials"></i> Test Requests</h1>
    <span style="color:var(--muted);font-size:.88rem"><?= count($allForCount) ?> total requests</span>
</div>

<?php if ($message): ?>
<div class="alert alert-<?= $msgType ?>" data-auto-dismiss>
    <i class="fas fa-<?= $msgType==='success'?'check-circle':'exclamation-circle' ?>"></i>
    <span><?= $message ?></span>
</div>
<?php endif; ?>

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

<?php if ($viewRequest): ?>
<!-- ═══════════════════ DETAIL VIEW ═══════════════════ -->
<div style="display:grid;grid-template-columns:1fr 1fr;gap:1.25rem;align-items:start">

    <!-- Left: Request Info + Status Update -->
    <div class="card">
        <div class="card-header">
            <h2><i class="fas fa-flask"></i> Request #<?= $viewRequest['id'] ?></h2>
            <a href="test_requests.php<?= $filterStatus ? '?status='.urlencode($filterStatus) : '' ?>"
               class="btn btn-sm btn-secondary">
                <i class="fas fa-arrow-left"></i> Back
            </a>
        </div>

        <dl style="display:grid;grid-template-columns:1fr 1fr;gap:.85rem;font-size:.9rem">
            <div>
                <dt style="font-weight:600;color:var(--muted);font-size:.78rem;text-transform:uppercase">Patient</dt>
                <dd><strong><?= htmlspecialchars($viewRequest['patient_name'], ENT_QUOTES, 'UTF-8') ?></strong></dd>
            </div>
            <div>
                <dt style="font-weight:600;color:var(--muted);font-size:.78rem;text-transform:uppercase">Test</dt>
                <dd>
                    <strong><?= htmlspecialchars($viewRequest['test_name'], ENT_QUOTES, 'UTF-8') ?></strong>
                    <code style="font-size:.72rem;background:#f1f5f9;padding:.1rem .35rem;border-radius:4px;margin-left:.3rem">
                        <?= htmlspecialchars($viewRequest['test_code']??'', ENT_QUOTES, 'UTF-8') ?>
                    </code>
                </dd>
            </div>
            <div>
                <dt style="font-weight:600;color:var(--muted);font-size:.78rem;text-transform:uppercase">Category</dt>
                <dd><?= htmlspecialchars($viewRequest['category'], ENT_QUOTES, 'UTF-8') ?></dd>
            </div>
            <div>
                <dt style="font-weight:600;color:var(--muted);font-size:.78rem;text-transform:uppercase">Priority</dt>
                <dd><?= priorityBadge($viewRequest['priority']) ?></dd>
            </div>
            <div>
                <dt style="font-weight:600;color:var(--muted);font-size:.78rem;text-transform:uppercase">Status</dt>
                <dd><?= reqStatusBadge($viewRequest['status']) ?></dd>
            </div>
            <div>
                <dt style="font-weight:600;color:var(--muted);font-size:.78rem;text-transform:uppercase">Request Date</dt>
                <dd><?= date('M j, Y', strtotime($viewRequest['request_date'])) ?></dd>
            </div>
            <?php if (!empty($viewRequest['sample_date'])): ?>
            <div>
                <dt style="font-weight:600;color:var(--muted);font-size:.78rem;text-transform:uppercase">Sample Date</dt>
                <dd><?= date('M j, Y', strtotime($viewRequest['sample_date'])) ?></dd>
            </div>
            <?php endif; ?>
            <?php if (!empty($viewRequest['test_normal_range'])): ?>
            <div>
                <dt style="font-weight:600;color:var(--muted);font-size:.78rem;text-transform:uppercase">Normal Range</dt>
                <dd><?= htmlspecialchars($viewRequest['test_normal_range'], ENT_QUOTES, 'UTF-8') ?></dd>
            </div>
            <?php endif; ?>
        </dl>

        <?php if (!empty($viewRequest['notes'])): ?>
        <div style="margin-top:1rem;padding:.75rem;background:#f8fafc;border-left:3px solid var(--primary);border-radius:0 6px 6px 0;font-size:.85rem">
            <strong>Patient Notes:</strong> <?= htmlspecialchars($viewRequest['notes'], ENT_QUOTES, 'UTF-8') ?>
        </div>
        <?php endif; ?>

        <?php if ($viewRequest['status'] !== 'Completed' && $viewRequest['status'] !== 'Cancelled'): ?>
        <div style="margin-top:1.25rem;padding-top:1rem;border-top:1px solid var(--border)">
            <h3 style="font-size:.88rem;font-weight:600;margin-bottom:.75rem">Update Status</h3>
            <form method="POST" style="display:flex;gap:.5rem;flex-wrap:wrap">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update_status">
                <input type="hidden" name="id" value="<?= $viewRequest['id'] ?>">
                <?php
                $nextStatuses = [
                    'Pending'          => ['Sample Collected','Cancelled'],
                    'Sample Collected' => ['Processing','Cancelled'],
                    'Processing'       => ['Completed','Cancelled'],
                ];
                $available = $nextStatuses[$viewRequest['status']] ?? [];
                foreach ($available as $ns):
                    $btnCls = ($ns === 'Cancelled') ? 'btn-danger' : 'btn-primary';
                ?>
                <button type="submit" name="status" value="<?= $ns ?>"
                        class="btn <?= $btnCls ?>"
                        <?= $ns === 'Cancelled' ? 'data-confirm="Cancel this request?"' : '' ?>>
                    <?php if ($ns === 'Sample Collected'): ?>
                        <i class="fas fa-tint"></i>
                    <?php elseif ($ns === 'Processing'): ?>
                        <i class="fas fa-spinner"></i>
                    <?php elseif ($ns === 'Completed'): ?>
                        <i class="fas fa-check"></i>
                    <?php else: ?>
                        <i class="fas fa-times"></i>
                    <?php endif; ?>
                    Mark as <?= htmlspecialchars($ns, ENT_QUOTES, 'UTF-8') ?>
                </button>
                <?php endforeach; ?>
            </form>
        </div>
        <?php endif; ?>
    </div>

    <!-- Right: Result Entry / Display -->
    <div class="card">
        <div class="card-header">
            <h2><i class="fas fa-file-medical-alt"></i> Test Result</h2>
            <?php if ($viewResult && $viewResult['is_released']): ?>
                <span class="badge badge-success"><i class="fas fa-check"></i> Released to Patient</span>
            <?php elseif ($viewResult): ?>
                <span class="badge badge-warning">Saved — Not Released</span>
            <?php endif; ?>
        </div>

        <?php if ($viewResult && $viewResult['is_released']): ?>
        <!-- Read-only: already released -->
        <dl style="display:grid;grid-template-columns:1fr 1fr;gap:.85rem;font-size:.9rem">
            <div>
                <dt style="font-weight:600;color:var(--muted);font-size:.78rem;text-transform:uppercase">Result Value</dt>
                <dd style="font-size:1.3rem;font-weight:700;color:var(--success)">
                    <?= htmlspecialchars($viewResult['result_value'], ENT_QUOTES, 'UTF-8') ?>
                    <?php if (!empty($viewResult['unit'])): ?>
                    <span style="font-size:.85rem;font-weight:400;color:var(--muted)">
                        <?= htmlspecialchars($viewResult['unit'], ENT_QUOTES, 'UTF-8') ?>
                    </span>
                    <?php endif; ?>
                </dd>
            </div>
            <div>
                <dt style="font-weight:600;color:var(--muted);font-size:.78rem;text-transform:uppercase">Interpretation</dt>
                <dd><?= interpBadge($viewResult['interpretation']) ?></dd>
            </div>
            <?php if (!empty($viewResult['normal_range'])): ?>
            <div>
                <dt style="font-weight:600;color:var(--muted);font-size:.78rem;text-transform:uppercase">Normal Range</dt>
                <dd><?= htmlspecialchars($viewResult['normal_range'], ENT_QUOTES, 'UTF-8') ?></dd>
            </div>
            <?php endif; ?>
            <div>
                <dt style="font-weight:600;color:var(--muted);font-size:.78rem;text-transform:uppercase">Performed By</dt>
                <dd><?= htmlspecialchars($viewResult['performed_by_name']??'—', ENT_QUOTES, 'UTF-8') ?></dd>
            </div>
            <div>
                <dt style="font-weight:600;color:var(--muted);font-size:.78rem;text-transform:uppercase">Result Date</dt>
                <dd><?= date('M j, Y g:i A', strtotime($viewResult['result_date'])) ?></dd>
            </div>
            <div>
                <dt style="font-weight:600;color:var(--muted);font-size:.78rem;text-transform:uppercase">Released At</dt>
                <dd><?= date('M j, Y g:i A', strtotime($viewResult['released_at'])) ?></dd>
            </div>
        </dl>
        <?php if (!empty($viewResult['remarks'])): ?>
        <div style="margin-top:1rem;padding:.75rem;background:#f8fafc;border-left:3px solid var(--success);border-radius:0 6px 6px 0;font-size:.85rem">
            <strong>Remarks:</strong> <?= htmlspecialchars($viewResult['remarks'], ENT_QUOTES, 'UTF-8') ?>
        </div>
        <?php endif; ?>

        <?php else: ?>
        <!-- Entry form: new result or saved-but-not-released -->
        <form method="POST" id="resultForm">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save_result">
            <input type="hidden" name="request_id" value="<?= $viewRequest['id'] ?>">

            <div class="form-grid" style="grid-template-columns:1fr 1fr">
                <div class="form-group">
                    <label>Result Value <span style="color:var(--danger)">*</span></label>
                    <input type="text" name="result_value" required placeholder="e.g. 5.2"
                           value="<?= htmlspecialchars($viewResult['result_value']??'', ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div class="form-group">
                    <label>Unit</label>
                    <input type="text" name="unit" placeholder="e.g. mg/dL"
                           value="<?= htmlspecialchars($viewResult['unit'] ?? $viewRequest['test_unit'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div class="form-group">
                    <label>Normal Range</label>
                    <input type="text" name="normal_range" placeholder="e.g. 70-100"
                           value="<?= htmlspecialchars($viewResult['normal_range'] ?? $viewRequest['test_normal_range'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div class="form-group">
                    <label>Interpretation</label>
                    <select name="interpretation">
                        <?php foreach (['Normal','Abnormal Low','Abnormal High','Critical'] as $opt): ?>
                        <option value="<?= $opt ?>"
                            <?= ($viewResult['interpretation']??'Normal')===$opt ? 'selected' : '' ?>>
                            <?= $opt ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group form-full">
                    <label>Remarks</label>
                    <textarea name="remarks" style="min-height:70px"
                              placeholder="Additional notes, observations..."><?= htmlspecialchars($viewResult['remarks']??'', ENT_QUOTES, 'UTF-8') ?></textarea>
                </div>
            </div>

            <div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:8px;padding:.85rem 1rem;margin-bottom:1rem">
                <label style="display:flex;align-items:center;gap:.6rem;cursor:pointer;font-size:.9rem;font-weight:600;color:#15803d">
                    <input type="checkbox" name="release_now" value="1" style="width:auto;accent-color:#16a34a">
                    Release result to patient immediately
                </label>
                <p style="font-size:.78rem;color:#64748b;margin-top:.3rem;margin-left:1.6rem">
                    If unchecked, result is saved but patient cannot see it until you release it.
                </p>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i>
                    <?= $viewResult ? 'Update Result' : 'Save Result' ?>
                </button>
                <?php if ($viewResult && !$viewResult['is_released']): ?>
                <button type="button" class="btn btn-success"
                        onclick="document.getElementById('releaseForm').submit()">
                    <i class="fas fa-paper-plane"></i> Release to Patient
                </button>
                <?php endif; ?>
            </div>
        </form>

        <?php if ($viewResult && !$viewResult['is_released']): ?>
        <form id="releaseForm" method="POST" style="display:none">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="release_result">
            <input type="hidden" name="request_id" value="<?= $viewRequest['id'] ?>">
        </form>
        <?php endif; ?>

        <?php endif; /* end if released / else entry form */ ?>
    </div>

</div>

<?php else: ?>
<!-- ═══════════════════ LIST VIEW ═══════════════════ -->

<div class="filter-bar">
    <input type="text" id="tableSearch" placeholder="Search patient, test...">
    <select id="priorityFilter" onchange="applyFilters()">
        <option value="">All Priorities</option>
        <option value="Routine"  <?= $filterPriority==='Routine'  ? 'selected' : '' ?>>Routine</option>
        <option value="Urgent"   <?= $filterPriority==='Urgent'   ? 'selected' : '' ?>>Urgent</option>
        <option value="STAT"     <?= $filterPriority==='STAT'     ? 'selected' : '' ?>>STAT</option>
    </select>
    <?php if ($filterStatus || $filterPriority): ?>
    <a href="test_requests.php" class="btn btn-secondary btn-sm">
        <i class="fas fa-times"></i> Clear Filters
    </a>
    <?php endif; ?>
</div>

<div class="card">
    <div class="card-header">
        <h2><i class="fas fa-list"></i>
            <?= $filterStatus ? htmlspecialchars($filterStatus, ENT_QUOTES, 'UTF-8') . ' Requests' : 'All Test Requests' ?>
        </h2>
        <span style="color:var(--muted);font-size:.85rem"><?= count($allRequests) ?> record(s)</span>
    </div>

    <?php if (empty($allRequests)): ?>
        <div class="empty-state">
            <i class="fas fa-vials"></i>
            <p>No test requests found<?= $filterStatus ? ' with status "'.htmlspecialchars($filterStatus, ENT_QUOTES, 'UTF-8').'"' : '' ?>.</p>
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
                    <th>Requested</th>
                    <th>Status</th>
                    <th>Result</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($allRequests as $i => $r):
                $result = $patientModel->getResultByRequestId((int)$r['id']);
            ?>
                <tr>
                    <td style="color:var(--muted);font-size:.8rem"><?= $i + 1 ?></td>
                    <td><strong><?= htmlspecialchars($r['patient_name'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                    <td>
                        <?= htmlspecialchars($r['test_name'], ENT_QUOTES, 'UTF-8') ?>
                        <code style="font-size:.7rem;background:#f1f5f9;padding:.1rem .3rem;border-radius:3px;margin-left:.3rem">
                            <?= htmlspecialchars($r['test_code']??'', ENT_QUOTES, 'UTF-8') ?>
                        </code>
                    </td>
                    <td style="font-size:.82rem;color:var(--muted)"><?= htmlspecialchars($r['category'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= priorityBadge($r['priority']) ?></td>
                    <td style="font-size:.82rem;color:var(--muted)"><?= date('M j, Y', strtotime($r['request_date'])) ?></td>
                    <td><?= reqStatusBadge($r['status']) ?></td>
                    <td>
                        <?php if (!$result): ?>
                            <span style="color:var(--muted);font-size:.8rem">—</span>
                        <?php elseif ($result['is_released']): ?>
                            <span class="badge badge-success" style="font-size:.7rem">
                                <i class="fas fa-check"></i> Released
                            </span>
                        <?php else: ?>
                            <span class="badge badge-warning" style="font-size:.7rem">
                                <i class="fas fa-lock"></i> Saved
                            </span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <a href="?view=<?= $r['id'] ?><?= $filterStatus ? '&status='.urlencode($filterStatus) : '' ?>"
                           class="btn btn-sm btn-primary btn-icon" title="View & Process">
                            <i class="fas fa-eye"></i>
                        </a>
                        <?php if ($r['status'] !== 'Completed' && $r['status'] !== 'Cancelled'): ?>
                        <form method="POST" style="display:inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="cancel_request">
                            <input type="hidden" name="id" value="<?= $r['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-danger btn-icon"
                                    data-confirm="Cancel this test request?" title="Cancel">
                                <i class="fas fa-times"></i>
                            </button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<script>
function applyFilters() {
    const priority = document.getElementById('priorityFilter').value;
    const url = new URL(window.location.href);
    if (priority) url.searchParams.set('priority', priority);
    else url.searchParams.delete('priority');
    window.location.href = url.toString();
}
</script>

<?php endif; /* end if viewRequest / else list */ ?>

<style>.req { color: var(--danger); }</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
