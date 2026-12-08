<?php
require_once __DIR__ . '/../includes/auth_check.php';
$auth = new AuthController();
$auth->requireLogin();

require_once __DIR__ . '/../controllers/equipmentController.php';
require_once __DIR__ . '/../models/Schedule.php';

$ctrl = new EquipmentController();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$eq = $id ? $ctrl->show($id) : false;

if (!$eq) {
    header('Location: ' . BASE_URL . '/pages/equipment.php');
    exit;
}

$userRole = $_SESSION['user_role'] ?? '';
$canEdit  = in_array($userRole, ['Admin', 'Technician']);

// Schedules linked to this equipment
$scheduleModel = new Schedule();
$allSchedules  = $scheduleModel->getAll();
$linkedSched   = array_filter($allSchedules, fn($s) => (int)($s['equipment_id'] ?? 0) === $id);

$pageTitle = htmlspecialchars($eq['name'], ENT_QUOTES, 'UTF-8');
$statusMap = [
    'Available'   => 'badge-success',
    'In Use'      => 'badge-info',
    'Maintenance' => 'badge-warning',
    'Retired'     => 'badge-secondary',
];
$statusCls = $statusMap[$eq['status']] ?? 'badge-secondary';

function schBadge2(string $s): string {
    $map = ['Scheduled' => 'badge-info', 'Done' => 'badge-success', 'Cancelled' => 'badge-danger'];
    return '<span class="badge ' . ($map[$s] ?? 'badge-secondary') . '">'
         . htmlspecialchars($s, ENT_QUOTES, 'UTF-8') . '</span>';
}
?>
<?php require_once __DIR__ . '/../includes/header.php'; ?>

<div class="page-header">
    <h1><i class="fas fa-flask"></i> Equipment Detail</h1>
    <div style="display:flex;gap:.5rem;flex-wrap:wrap">
        <?php if ($canEdit): ?>
        <a href="<?= BASE_URL ?>/pages/equipment.php?edit=<?= $eq['id'] ?>" class="btn btn-warning">
            <i class="fas fa-edit"></i> Edit
        </a>
        <?php endif; ?>
        <a href="<?= BASE_URL ?>/pages/equipment.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Back
        </a>
    </div>
</div>

<div style="display:grid;grid-template-columns:2fr 1fr;gap:1.25rem;align-items:start">

    <!-- Main Info -->
    <div style="display:flex;flex-direction:column;gap:1.25rem">

        <!-- Equipment Details Card -->
        <div class="card">
            <div class="card-header">
                <h2><i class="fas fa-info-circle"></i> <?= htmlspecialchars($eq['name'], ENT_QUOTES, 'UTF-8') ?></h2>
                <span class="badge <?= $statusCls ?>"><?= htmlspecialchars($eq['status'], ENT_QUOTES, 'UTF-8') ?></span>
            </div>

            <dl style="display:grid;grid-template-columns:1fr 1fr;gap:.85rem;font-size:.9rem">
                <?php
                $fields = [
                    'Category'         => $eq['category'],
                    'Model'            => $eq['model']            ?? '—',
                    'Serial Number'    => $eq['serial_number']    ?? '—',
                    'Location'         => $eq['location']         ?? '—',
                    'Purchase Date'    => $eq['purchase_date']    ?? '—',
                    'Warranty Expiry'  => $eq['warranty_expiry']  ?? '—',
                    'Last Calibrated'  => $eq['last_calibrated']  ?? '—',
                    'Next Calibration' => $eq['next_calibration'] ?? '—',
                    'Added By'         => $eq['added_by_name']    ?? '—',
                ];
                foreach ($fields as $label => $value):
                    // Highlight overdue calibration
                    $highlight = '';
                    if ($label === 'Next Calibration' && $value !== '—' && $value < date('Y-m-d')) {
                        $highlight = 'color:var(--danger);font-weight:600';
                    }
                ?>
                <div>
                    <dt style="font-weight:600;color:var(--muted);font-size:.78rem;text-transform:uppercase;margin-bottom:.2rem">
                        <?= $label ?>
                    </dt>
                    <dd style="<?= $highlight ?>">
                        <?= htmlspecialchars($value, ENT_QUOTES, 'UTF-8') ?>
                        <?php if ($label === 'Next Calibration' && $value !== '—' && $value < date('Y-m-d')): ?>
                            <span class="badge badge-danger" style="font-size:.65rem;margin-left:.3rem">Overdue</span>
                        <?php elseif ($label === 'Warranty Expiry' && $value !== '—' && $value < date('Y-m-d')): ?>
                            <span class="badge badge-danger" style="font-size:.65rem;margin-left:.3rem">Expired</span>
                        <?php endif; ?>
                    </dd>
                </div>
                <?php endforeach; ?>
            </dl>

            <?php if (!empty($eq['notes'])): ?>
            <div style="margin-top:1rem;padding-top:1rem;border-top:1px solid var(--border)">
                <h3 style="font-size:.85rem;font-weight:600;color:var(--muted);text-transform:uppercase;letter-spacing:.05em;margin-bottom:.5rem">
                    Notes
                </h3>
                <p style="line-height:1.7;white-space:pre-wrap;font-size:.9rem">
                    <?= htmlspecialchars($eq['notes'], ENT_QUOTES, 'UTF-8') ?>
                </p>
            </div>
            <?php endif; ?>
        </div>

        <!-- Linked Schedules -->
        <div class="card">
            <div class="card-header">
                <h2><i class="fas fa-calendar-alt"></i> Linked Schedules</h2>
                <a href="<?= BASE_URL ?>/pages/lab_schedule.php" class="btn btn-sm btn-secondary">View All</a>
            </div>
            <?php if (empty($linkedSched)): ?>
                <div class="empty-state" style="padding:1.5rem">
                    <i class="fas fa-calendar-alt"></i>
                    <p>No schedules linked to this equipment.</p>
                </div>
            <?php else: ?>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr><th>Title</th><th>Date</th><th>Time</th><th>Booked By</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($linkedSched as $s): ?>
                        <tr>
                            <td><?= htmlspecialchars($s['title'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($s['scheduled_date'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <?= htmlspecialchars(substr($s['start_time'], 0, 5), ENT_QUOTES, 'UTF-8') ?>
                                &ndash;
                                <?= htmlspecialchars(substr($s['end_time'], 0, 5), ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td><?= htmlspecialchars($s['booked_by_name'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= schBadge2($s['status']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>

    </div>

    <!-- Sidebar: Actions + Record Info -->
    <div style="display:flex;flex-direction:column;gap:1rem">

        <div class="card">
            <div class="card-header"><h2><i class="fas fa-bolt"></i> Actions</h2></div>
            <div style="display:flex;flex-direction:column;gap:.5rem">
                <?php if ($canEdit): ?>
                <a href="<?= BASE_URL ?>/pages/equipment.php?edit=<?= $eq['id'] ?>"
                   class="btn btn-warning" style="justify-content:center">
                    <i class="fas fa-edit"></i> Edit Equipment
                </a>
                <form method="POST" action="<?= BASE_URL ?>/pages/equipment.php">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= $eq['id'] ?>">
                    <button type="submit" class="btn btn-danger"
                            style="width:100%;justify-content:center"
                            data-confirm="Permanently delete this equipment?">
                        <i class="fas fa-trash"></i> Delete
                    </button>
                </form>
                <?php endif; ?>
                <a href="<?= BASE_URL ?>/pages/equipment.php"
                   class="btn btn-secondary" style="justify-content:center">
                    <i class="fas fa-list"></i> All Equipment
                </a>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h2><i class="fas fa-clock"></i> Record Info</h2></div>
            <dl style="font-size:.85rem;display:grid;gap:.6rem">
                <div>
                    <dt style="font-weight:600;color:var(--muted);font-size:.75rem;text-transform:uppercase">Created</dt>
                    <dd><?= !empty($eq['created_at']) ? date('M j, Y', strtotime($eq['created_at'])) : '—' ?></dd>
                </div>
                <div>
                    <dt style="font-weight:600;color:var(--muted);font-size:.75rem;text-transform:uppercase">Last Updated</dt>
                    <dd><?= !empty($eq['updated_at']) ? date('M j, Y', strtotime($eq['updated_at'])) : '—' ?></dd>
                </div>
            </dl>
        </div>

    </div>

</div>

<style>
@media (max-width: 768px) {
    div[style*="grid-template-columns:2fr 1fr"] { grid-template-columns: 1fr !important; }
}
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
