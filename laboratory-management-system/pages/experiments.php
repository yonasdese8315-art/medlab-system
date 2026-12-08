<?php
require_once __DIR__ . '/../includes/auth_check.php';
$auth = new AuthController();
$auth->requireLogin();

require_once __DIR__ . '/../controllers/experimentController.php';
require_once __DIR__ . '/../models/Equipment.php';
$ctrl          = new ExperimentController();
$equipmentModel = new Equipment();

$message = '';
$msgType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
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
        $ctrl->destroy((int)$_POST['id']);
        $message = 'Experiment deleted.';
    }
}

$editRecord = null;
$linkedIds  = [];
if (isset($_GET['edit'])) {
    $editRecord = $ctrl->show((int)$_GET['edit']);
    if ($editRecord) {
        $linkedIds = $ctrl->getLinkedEquipmentIds((int)$_GET['edit']);
    }
}

// Pagination — Researchers only see their own experiments
$perPage    = 15;
$page       = max(1, (int)($_GET['page'] ?? 1));
$userRole   = $_SESSION['user_role'] ?? '';
$userId     = (int)($_SESSION['user_id'] ?? 0);

if ($userRole === 'Researcher') {
    $total       = $ctrl->countByResearcher($userId);
    $experiments = $ctrl->getByResearcher($userId, $page, $perPage);
} else {
    $total       = $ctrl->countAll();
    $experiments = $ctrl->getPaginated($page, $perPage);
}
$totalPages = (int) ceil($total / $perPage);
$allEquipment = $equipmentModel->getAll();

$pageTitle     = 'Experiments';
$statusOptions = ['Ongoing', 'Completed', 'Paused', 'Cancelled'];

function expBadge(string $s): string {
    $map = ['Ongoing'=>'badge-info','Completed'=>'badge-success','Paused'=>'badge-warning','Cancelled'=>'badge-danger'];
    return '<span class="badge '.($map[$s]??'badge-secondary').'">'.htmlspecialchars($s,ENT_QUOTES,'UTF-8').'</span>';
}
?>
<?php require_once __DIR__ . '/../includes/header.php'; ?>

<div class="page-header">
    <h1><i class="fas fa-vial"></i> Experiments</h1>
    <button class="btn btn-primary" onclick="toggleForm('addForm')">
        <i class="fas fa-plus"></i> New Experiment
    </button>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?= $msgType ?>" data-auto-dismiss>
        <i class="fas fa-<?= $msgType === 'success' ? 'check-circle' : 'exclamation-circle' ?>"></i>
        <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
    </div>
<?php endif; ?>

<!-- Add Form -->
<div id="addForm" class="card" style="margin-bottom:1.25rem;display:none">
    <div class="card-header">
        <h2><i class="fas fa-plus-circle"></i> Add New Experiment</h2>
        <button class="btn btn-sm btn-secondary" onclick="toggleForm('addForm')"><i class="fas fa-times"></i> Cancel</button>
    </div>
    <form method="POST">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create">
        <div class="form-grid">
            <div class="form-group form-full">
                <label>Title <span class="req">*</span></label>
                <input type="text" name="title" required placeholder="Experiment title">
            </div>
            <div class="form-group">
                <label>Start Date <span class="req">*</span></label>
                <input type="date" name="start_date" required>
            </div>
            <div class="form-group">
                <label>End Date</label>
                <input type="date" name="end_date">
            </div>
            <div class="form-group">
                <label>Status</label>
                <select name="status">
                    <?php foreach ($statusOptions as $s): ?>
                        <option value="<?= $s ?>"><?= $s ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group form-full">
                <label>Equipment Used</label>
                <?php if (empty($allEquipment)): ?>
                    <p style="color:var(--muted);font-size:.85rem;padding:.5rem">No equipment available. <a href="<?= BASE_URL ?>/pages/equipment.php">Add equipment first.</a></p>
                <?php else: ?>
                <div class="checkbox-grid">
                    <?php foreach ($allEquipment as $eq): ?>
                        <label class="checkbox-item">
                            <input type="checkbox" name="equipment_ids[]" value="<?= $eq['id'] ?>">
                            <?= htmlspecialchars($eq['name'], ENT_QUOTES, 'UTF-8') ?>
                            <span class="badge badge-secondary" style="font-size:.7rem"><?= htmlspecialchars($eq['category'], ENT_QUOTES, 'UTF-8') ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
            <div class="form-group form-full">
                <label>Description</label>
                <textarea name="description" placeholder="Experiment description..."></textarea>
            </div>
            <div class="form-group form-full">
                <label>Results</label>
                <textarea name="results" placeholder="Results / findings..."></textarea>
            </div>
            <div class="form-group form-full">
                <label>Notes</label>
                <textarea name="notes" placeholder="Additional notes..."></textarea>
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Experiment</button>
            <button type="button" class="btn btn-secondary" onclick="toggleForm('addForm')">Cancel</button>
        </div>
    </form>
</div>

<!-- Edit Form -->
<?php if ($editRecord): ?>
<div class="card" style="margin-bottom:1.25rem">
    <div class="card-header">
        <h2><i class="fas fa-edit"></i> Edit: <?= htmlspecialchars($editRecord['title'], ENT_QUOTES, 'UTF-8') ?></h2>
        <a href="experiments.php" class="btn btn-sm btn-secondary"><i class="fas fa-times"></i> Cancel</a>
    </div>
    <form method="POST">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="update">
        <input type="hidden" name="id" value="<?= $editRecord['id'] ?>">
        <div class="form-grid">
            <div class="form-group form-full">
                <label>Title <span class="req">*</span></label>
                <input type="text" name="title" required value="<?= htmlspecialchars($editRecord['title'], ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div class="form-group">
                <label>Start Date <span class="req">*</span></label>
                <input type="date" name="start_date" required value="<?= htmlspecialchars($editRecord['start_date'], ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div class="form-group">
                <label>End Date</label>
                <input type="date" name="end_date" value="<?= htmlspecialchars($editRecord['end_date'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div class="form-group">
                <label>Status</label>
                <select name="status">
                    <?php foreach ($statusOptions as $s): ?>
                        <option value="<?= $s ?>" <?= $editRecord['status'] === $s ? 'selected' : '' ?>><?= $s ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group form-full">
                <label>Equipment Used</label>
                <div class="checkbox-grid">
                    <?php foreach ($allEquipment as $eq): ?>
                        <label class="checkbox-item">
                            <input type="checkbox" name="equipment_ids[]" value="<?= $eq['id'] ?>"
                                <?= in_array($eq['id'], $linkedIds) ? 'checked' : '' ?>>
                            <?= htmlspecialchars($eq['name'], ENT_QUOTES, 'UTF-8') ?>
                            <span class="badge badge-secondary" style="font-size:.7rem"><?= htmlspecialchars($eq['category'], ENT_QUOTES, 'UTF-8') ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="form-group form-full">
                <label>Description</label>
                <textarea name="description"><?= htmlspecialchars($editRecord['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
            </div>
            <div class="form-group form-full">
                <label>Results</label>
                <textarea name="results"><?= htmlspecialchars($editRecord['results'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
            </div>
            <div class="form-group form-full">
                <label>Notes</label>
                <textarea name="notes"><?= htmlspecialchars($editRecord['notes'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Update Experiment</button>
            <a href="experiments.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>
<?php endif; ?>

<!-- List -->
<div class="card">
    <div class="card-header">
        <h2><i class="fas fa-list"></i> All Experiments</h2>
        <span style="color:var(--muted);font-size:.85rem"><?= $total ?> record(s)</span>
    </div>
    <div class="filter-bar">
        <input type="text" id="tableSearch" placeholder="Search experiments...">
        <select id="statusFilter">
            <option value="">All Statuses</option>
            <?php foreach ($statusOptions as $s): ?>
                <option value="<?= strtolower($s) ?>"><?= $s ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <?php if (empty($experiments)): ?>
        <div class="empty-state"><i class="fas fa-vial"></i><p>No experiments recorded yet.</p></div>
    <?php else: ?>
    <div class="table-responsive">
        <table>
            <thead>
                <tr><th>#</th><th>Title</th><th>Researcher</th><th>Start Date</th><th>End Date</th><th>Status</th><th>Actions</th></tr>
            </thead>
            <tbody>
            <?php foreach ($experiments as $i => $exp): ?>
                <tr>
                    <td><?= ($page - 1) * $perPage + $i + 1 ?></td>
                    <td>
                        <a href="view_experiment.php?id=<?= $exp['id'] ?>">
                            <strong><?= htmlspecialchars($exp['title'], ENT_QUOTES, 'UTF-8') ?></strong>
                        </a>
                    </td>
                    <td><?= htmlspecialchars($exp['researcher_name'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($exp['start_date'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($exp['end_date'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= expBadge($exp['status']) ?></td>
                    <td>
                        <a href="view_experiment.php?id=<?= $exp['id'] ?>" class="btn btn-sm btn-info btn-icon" title="View">
                            <i class="fas fa-eye"></i>
                        </a>
                        <a href="experiments.php?edit=<?= $exp['id'] ?>" class="btn btn-sm btn-warning btn-icon" title="Edit">
                            <i class="fas fa-edit"></i>
                        </a>
                        <form method="POST" style="display:inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= $exp['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-danger btn-icon"
                                    data-confirm="Delete this experiment?" title="Delete">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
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
.checkbox-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
    gap: .4rem;
    padding: .5rem;
    border: 1px solid var(--border);
    border-radius: var(--radius);
    background: #f8fafc;
    max-height: 180px;
    overflow-y: auto;
}
.checkbox-item {
    display: flex;
    align-items: center;
    gap: .4rem;
    font-size: .85rem;
    cursor: pointer;
    padding: .2rem .4rem;
    border-radius: 4px;
}
.checkbox-item:hover { background: #e2e8f0; }
.checkbox-item input[type="checkbox"] { cursor: pointer; }
.pagination {
    display: flex;
    gap: .4rem;
    align-items: center;
    padding: .75rem 0 .25rem;
    flex-wrap: wrap;
}
</style>
<script>
function toggleForm(id) {
    const el = document.getElementById(id);
    el.style.display = el.style.display === 'none' ? 'block' : 'none';
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
