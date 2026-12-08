<?php
require_once __DIR__ . '/../includes/auth_check.php';
$auth = new AuthController();
$auth->requireLogin();

require_once __DIR__ . '/../controllers/equipmentController.php';
$ctrl = new EquipmentController();

$userRole = $_SESSION['user_role'] ?? '';
$canEdit  = in_array($userRole, ['Admin', 'Technician']); // Researchers can only view

$message = '';
$msgType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    if (!$canEdit) {
        http_response_code(403);
        die('<p style="font-family:sans-serif;padding:2rem">Access denied.</p>');
    }
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $result  = $ctrl->store($_POST);
        $message = $result['success'] ? $result['message'] : implode(' ', $result['errors']);
        $msgType = $result['success'] ? 'success' : 'danger';

    } elseif ($action === 'update' && isset($_POST['id'])) {
        $result  = $ctrl->update((int)$_POST['id'], $_POST);
        $message = $result['success'] ? $result['message'] : implode(' ', $result['errors']);
        $msgType = $result['success'] ? 'success' : 'danger';

    } elseif ($action === 'delete' && isset($_POST['id'])) {
        $result  = $ctrl->destroy((int)$_POST['id']);
        $message = $result['message'];
    }
}

$editRecord = null;
if (isset($_GET['edit'])) {
    $editRecord = $ctrl->show((int)$_GET['edit']);
}

// Pagination
$perPage    = 15;
$page       = max(1, (int)($_GET['page'] ?? 1));
$total      = $ctrl->countAll();
$totalPages = (int) ceil($total / $perPage);
$equipment  = $ctrl->getPaginated($page, $perPage);

$pageTitle     = 'Equipment';
$statusOptions = ['Available', 'In Use', 'Maintenance', 'Retired'];
$categories    = ['Analyzer', 'Centrifuge', 'Microscope', 'Incubator', 'Refrigerator',
                  'Sterilizer', 'Pipette', 'Spectrophotometer', 'Other'];

function eqBadge(string $s): string {
    $map = ['Available'=>'badge-success','In Use'=>'badge-info','Maintenance'=>'badge-warning','Retired'=>'badge-secondary'];
    return '<span class="badge '.($map[$s]??'badge-secondary').'">'.htmlspecialchars($s,ENT_QUOTES,'UTF-8').'</span>';
}
?>
<?php require_once __DIR__ . '/../includes/header.php'; ?>

<div class="page-header">
    <h1><i class="fas fa-flask"></i> Equipment</h1>
    <?php if ($canEdit): ?>
    <button class="btn btn-primary" onclick="toggleForm('addForm')">
        <i class="fas fa-plus"></i> Add Equipment
    </button>
    <?php else: ?>
    <span class="badge badge-info" style="font-size:.82rem;padding:.4rem .85rem">
        <i class="fas fa-eye"></i> View Only — Contact a Technician to add equipment
    </span>
    <?php endif; ?>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?= $msgType ?>" data-auto-dismiss>
        <i class="fas fa-<?= $msgType === 'success' ? 'check-circle' : 'exclamation-circle' ?>"></i>
        <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
    </div>
<?php endif; ?>

<!-- Add Form -->
<?php if ($canEdit): ?>
<div id="addForm" class="card" style="margin-bottom:1.25rem;display:none">
    <div class="card-header">
        <h2><i class="fas fa-plus-circle"></i> Add New Equipment</h2>
        <button class="btn btn-sm btn-secondary" onclick="toggleForm('addForm')">
            <i class="fas fa-times"></i> Cancel
        </button>
    </div>
    <form method="POST">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create">
        <div class="form-grid">
            <div class="form-group">
                <label>Name <span class="req">*</span></label>
                <input type="text" name="name" required placeholder="e.g. Centrifuge Model X">
            </div>
            <div class="form-group">
                <label>Category <span class="req">*</span></label>
                <select name="category" required>
                    <option value="">— Select —</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= $c ?>"><?= $c ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Model</label>
                <input type="text" name="model" placeholder="Model number">
            </div>
            <div class="form-group">
                <label>Serial Number</label>
                <input type="text" name="serial_number" placeholder="Serial #">
            </div>
            <div class="form-group">
                <label>Location</label>
                <input type="text" name="location" placeholder="Lab room / shelf">
            </div>
            <div class="form-group">
                <label>Status</label>
                <select name="status">
                    <?php foreach ($statusOptions as $s): ?>
                        <option value="<?= $s ?>"><?= $s ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Purchase Date</label>
                <input type="date" name="purchase_date">
            </div>
            <div class="form-group">
                <label>Warranty Expiry</label>
                <input type="date" name="warranty_expiry">
            </div>
            <div class="form-group">
                <label>Last Calibrated</label>
                <input type="date" name="last_calibrated">
            </div>
            <div class="form-group">
                <label>Next Calibration Due</label>
                <input type="date" name="next_calibration">
            </div>
            <div class="form-group form-full">
                <label>Notes</label>
                <textarea name="notes" placeholder="Additional notes..."></textarea>
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Equipment</button>
            <button type="button" class="btn btn-secondary" onclick="toggleForm('addForm')">Cancel</button>
        </div>
    </form>
</div>
<?php endif; ?>

<!-- Edit Form -->
<?php if ($editRecord): ?>
<div class="card" style="margin-bottom:1.25rem">
    <div class="card-header">
        <h2><i class="fas fa-edit"></i> Edit: <?= htmlspecialchars($editRecord['name'], ENT_QUOTES, 'UTF-8') ?></h2>
        <a href="equipment.php" class="btn btn-sm btn-secondary"><i class="fas fa-times"></i> Cancel</a>
    </div>
    <form method="POST">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="update">
        <input type="hidden" name="id" value="<?= $editRecord['id'] ?>">
        <div class="form-grid">
            <div class="form-group">
                <label>Name <span class="req">*</span></label>
                <input type="text" name="name" required value="<?= htmlspecialchars($editRecord['name'], ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div class="form-group">
                <label>Category <span class="req">*</span></label>
                <select name="category" required>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= $c ?>" <?= $editRecord['category'] === $c ? 'selected' : '' ?>><?= $c ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Model</label>
                <input type="text" name="model" value="<?= htmlspecialchars($editRecord['model'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div class="form-group">
                <label>Serial Number</label>
                <input type="text" name="serial_number" value="<?= htmlspecialchars($editRecord['serial_number'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div class="form-group">
                <label>Location</label>
                <input type="text" name="location" value="<?= htmlspecialchars($editRecord['location'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div class="form-group">
                <label>Status</label>
                <select name="status">
                    <?php foreach ($statusOptions as $s): ?>
                        <option value="<?= $s ?>" <?= $editRecord['status'] === $s ? 'selected' : '' ?>><?= $s ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Purchase Date</label>
                <input type="date" name="purchase_date" value="<?= htmlspecialchars($editRecord['purchase_date'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div class="form-group">
                <label>Warranty Expiry</label>
                <input type="date" name="warranty_expiry" value="<?= htmlspecialchars($editRecord['warranty_expiry'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div class="form-group">
                <label>Last Calibrated</label>
                <input type="date" name="last_calibrated" value="<?= htmlspecialchars($editRecord['last_calibrated'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div class="form-group">
                <label>Next Calibration Due</label>
                <input type="date" name="next_calibration" value="<?= htmlspecialchars($editRecord['next_calibration'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div class="form-group form-full">
                <label>Notes</label>
                <textarea name="notes"><?= htmlspecialchars($editRecord['notes'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Update Equipment</button>
            <a href="equipment.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>
<?php endif; ?>

<!-- List -->
<div class="card">
    <div class="card-header">
        <h2><i class="fas fa-list"></i> Equipment List</h2>
        <span style="color:var(--muted);font-size:.85rem"><?= $total ?> record(s)</span>
    </div>
    <div class="filter-bar">
        <input type="text" id="tableSearch" placeholder="Search equipment...">
        <select id="statusFilter">
            <option value="">All Statuses</option>
            <?php foreach ($statusOptions as $s): ?>
                <option value="<?= strtolower($s) ?>"><?= $s ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <?php if (empty($equipment)): ?>
        <div class="empty-state"><i class="fas fa-flask"></i><p>No equipment records found.</p></div>
    <?php else: ?>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>#</th><th>Name</th><th>Category</th><th>Model</th>
                    <th>Location</th><th>Status</th><th>Added By</th><th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($equipment as $i => $eq): ?>
                <tr>
                    <td><?= ($page - 1) * $perPage + $i + 1 ?></td>
                    <td>
                        <a href="view_equipment.php?id=<?= $eq['id'] ?>">
                            <strong><?= htmlspecialchars($eq['name'], ENT_QUOTES, 'UTF-8') ?></strong>
                        </a>
                    </td>
                    <td><?= htmlspecialchars($eq['category'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($eq['model'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($eq['location'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= eqBadge($eq['status']) ?></td>
                    <td><?= htmlspecialchars($eq['added_by_name'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                    <td>
                        <a href="<?= BASE_URL ?>/pages/view_equipment.php?id=<?= $eq['id'] ?>" class="btn btn-sm btn-info btn-icon" title="View">
                            <i class="fas fa-eye"></i>
                        </a>
                        <?php if ($canEdit): ?>
                        <a href="<?= BASE_URL ?>/pages/equipment.php?edit=<?= $eq['id'] ?>" class="btn btn-sm btn-warning btn-icon" title="Edit">
                            <i class="fas fa-edit"></i>
                        </a>
                        <form method="POST" style="display:inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= $eq['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-danger btn-icon"
                                    data-confirm="Delete '<?= htmlspecialchars($eq['name'], ENT_QUOTES, 'UTF-8') ?>'?" title="Delete">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
    <div class="pagination">
        <?php if ($page > 1): ?>
            <a href="?page=<?= $page - 1 ?>" class="btn btn-sm btn-secondary"><i class="fas fa-chevron-left"></i> Prev</a>
        <?php endif; ?>
        <?php for ($p = max(1, $page - 2); $p <= min($totalPages, $page + 2); $p++): ?>
            <a href="?page=<?= $p ?>" class="btn btn-sm <?= $p === $page ? 'btn-primary' : 'btn-secondary' ?>"><?= $p ?></a>
        <?php endfor; ?>
        <?php if ($page < $totalPages): ?>
            <a href="?page=<?= $page + 1 ?>" class="btn btn-sm btn-secondary">Next <i class="fas fa-chevron-right"></i></a>
        <?php endif; ?>
        <span style="color:var(--muted);font-size:.82rem;align-self:center">Page <?= $page ?> of <?= $totalPages ?></span>
    </div>
    <?php endif; ?>
    <?php endif; ?>
</div>

<style>
.req { color: var(--danger); }
.pagination { display:flex; gap:.4rem; align-items:center; padding:.75rem 0 .25rem; flex-wrap:wrap; }
</style>
<script>
function toggleForm(id) {
    const el = document.getElementById(id);
    el.style.display = el.style.display === 'none' ? 'block' : 'none';
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
