<?php
require_once __DIR__ . '/../includes/auth_check.php';
$auth = new AuthController();
$auth->requireLogin();

require_once __DIR__ . '/../controllers/scheduleController.php';
require_once __DIR__ . '/../models/Equipment.php';

$ctrl           = new ScheduleController();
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
        $message = 'Schedule deleted.';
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
$schedules  = $ctrl->getPaginated($page, $perPage);

$allEquipment  = $equipmentModel->getAll();
$pageTitle     = 'Lab Schedule';
$statusOptions = ['Scheduled', 'Done', 'Cancelled'];

function schBadge(string $s): string {
    $map = ['Scheduled'=>'badge-info','Done'=>'badge-success','Cancelled'=>'badge-danger'];
    return '<span class="badge '.($map[$s]??'badge-secondary').'">'.htmlspecialchars($s,ENT_QUOTES,'UTF-8').'</span>';
}
?>
<?php require_once __DIR__ . '/../includes/header.php'; ?>

<div class="page-header">
    <h1><i class="fas fa-calendar-alt"></i> Lab Schedule</h1>
    <button class="btn btn-primary" onclick="toggleForm('addForm')">
        <i class="fas fa-plus"></i> New Schedule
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
        <h2><i class="fas fa-plus-circle"></i> Create Schedule</h2>
        <button class="btn btn-sm btn-secondary" onclick="toggleForm('addForm')"><i class="fas fa-times"></i> Cancel</button>
    </div>
    <form method="POST">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create">
        <div class="form-grid">
            <div class="form-group form-full">
                <label>Title <span class="req">*</span></label>
                <input type="text" name="title" required placeholder="Schedule title / purpose">
            </div>
            <div class="form-group">
                <label>Equipment</label>
                <select name="equipment_id">
                    <option value="">— None —</option>
                    <?php foreach ($allEquipment as $eq): ?>
                        <option value="<?= $eq['id'] ?>"><?= htmlspecialchars($eq['name'], ENT_QUOTES, 'UTF-8') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Date <span class="req">*</span></label>
                <input type="date" name="scheduled_date" required>
            </div>
            <div class="form-group">
                <label>Start Time <span class="req">*</span></label>
                <input type="time" name="start_time" required>
            </div>
            <div class="form-group">
                <label>End Time <span class="req">*</span></label>
                <input type="time" name="end_time" required>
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
                <label>Purpose / Notes</label>
                <textarea name="notes" placeholder="Purpose or additional notes..."></textarea>
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Schedule</button>
            <button type="button" class="btn btn-secondary" onclick="toggleForm('addForm')">Cancel</button>
        </div>
    </form>
</div>

<!-- Edit Form -->
<?php if ($editRecord): ?>
<div class="card" style="margin-bottom:1.25rem">
    <div class="card-header">
        <h2><i class="fas fa-edit"></i> Edit: <?= htmlspecialchars($editRecord['title'], ENT_QUOTES, 'UTF-8') ?></h2>
        <a href="lab_schedule.php" class="btn btn-sm btn-secondary"><i class="fas fa-times"></i> Cancel</a>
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
                <label>Equipment</label>
                <select name="equipment_id">
                    <option value="">— None —</option>
                    <?php foreach ($allEquipment as $eq): ?>
                        <option value="<?= $eq['id'] ?>" <?= (int)($editRecord['equipment_id'] ?? 0) === $eq['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($eq['name'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Date <span class="req">*</span></label>
                <input type="date" name="scheduled_date" required value="<?= htmlspecialchars($editRecord['scheduled_date'], ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div class="form-group">
                <label>Start Time <span class="req">*</span></label>
                <input type="time" name="start_time" required value="<?= htmlspecialchars($editRecord['start_time'], ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div class="form-group">
                <label>End Time <span class="req">*</span></label>
                <input type="time" name="end_time" required value="<?= htmlspecialchars($editRecord['end_time'], ENT_QUOTES, 'UTF-8') ?>">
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
                <label>Purpose / Notes</label>
                <textarea name="notes"><?= htmlspecialchars($editRecord['purpose'] ?? $editRecord['notes'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Update Schedule</button>
            <a href="lab_schedule.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>
<?php endif; ?>

<!-- List -->
<div class="card">
    <div class="card-header">
        <h2><i class="fas fa-list"></i> All Schedules</h2>
        <span style="color:var(--muted);font-size:.85rem"><?= $total ?> record(s)</span>
    </div>
    <div class="filter-bar">
        <input type="text" id="tableSearch" placeholder="Search schedules...">
        <select id="statusFilter">
            <option value="">All Statuses</option>
            <?php foreach ($statusOptions as $s): ?>
                <option value="<?= strtolower($s) ?>"><?= $s ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <?php if (empty($schedules)): ?>
        <div class="empty-state"><i class="fas fa-calendar-alt"></i><p>No schedules found.</p></div>
    <?php else: ?>
    <div class="table-responsive">
        <table>
            <thead>
                <tr><th>#</th><th>Title</th><th>Date</th><th>Time</th><th>Equipment</th><th>Booked By</th><th>Status</th><th>Actions</th></tr>
            </thead>
            <tbody>
            <?php foreach ($schedules as $i => $s): ?>
                <tr>
                    <td><?= ($page - 1) * $perPage + $i + 1 ?></td>
                    <td><strong><?= htmlspecialchars($s['title'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                    <td><?= htmlspecialchars($s['scheduled_date'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td>
                        <?= htmlspecialchars(substr($s['start_time'],0,5), ENT_QUOTES, 'UTF-8') ?>
                        &ndash;
                        <?= htmlspecialchars(substr($s['end_time'],0,5), ENT_QUOTES, 'UTF-8') ?>
                    </td>
                    <td><?= htmlspecialchars($s['equipment_name'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($s['booked_by_name'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= schBadge($s['status']) ?></td>
                    <td>
                        <a href="lab_schedule.php?edit=<?= $s['id'] ?>" class="btn btn-sm btn-warning btn-icon" title="Edit">
                            <i class="fas fa-edit"></i>
                        </a>
                        <form method="POST" style="display:inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= $s['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-danger btn-icon"
                                    data-confirm="Delete this schedule?" title="Delete">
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
.pagination { display:flex; gap:.4rem; align-items:center; padding:.75rem 0 .25rem; flex-wrap:wrap; }
</style>
<script>
function toggleForm(id) {
    const el = document.getElementById(id);
    el.style.display = el.style.display === 'none' ? 'block' : 'none';
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
