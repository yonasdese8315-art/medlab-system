<?php
require_once __DIR__ . '/../includes/auth_check.php';
$auth = new AuthController();
$auth->requireLogin();

require_once __DIR__ . '/../controllers/experimentController.php';
require_once __DIR__ . '/../models/Experiment.php';
$ctrl = new ExperimentController();

$id  = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$exp = $id ? $ctrl->show($id) : false;

if (!$exp) {
    header('Location: ' . BASE_URL . '/pages/experiments.php');
    exit;
}

// Linked equipment
$linkedEquipment = (new Experiment())->getLinkedEquipment($id);

$pageTitle = htmlspecialchars($exp['title'], ENT_QUOTES, 'UTF-8');

$statusMap = ['Ongoing'=>'badge-info','Completed'=>'badge-success','Paused'=>'badge-warning','Cancelled'=>'badge-danger'];
$statusCls = $statusMap[$exp['status']] ?? 'badge-secondary';
?>
<?php require_once __DIR__ . '/../includes/header.php'; ?>

<div class="page-header">
    <h1><i class="fas fa-vial"></i> Experiment Detail</h1>
    <div style="display:flex;gap:.5rem;flex-wrap:wrap">
        <a href="<?= BASE_URL ?>/pages/experiments.php?edit=<?= $exp['id'] ?>" class="btn btn-warning">
            <i class="fas fa-edit"></i> Edit
        </a>
        <a href="<?= BASE_URL ?>/pages/experiments.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Back
        </a>
    </div>
</div>

<div style="display:grid;grid-template-columns:2fr 1fr;gap:1.25rem;align-items:start">

    <!-- Main Info -->
    <div style="display:flex;flex-direction:column;gap:1.25rem">
    <div class="card">
        <div class="card-header">
            <h2><i class="fas fa-info-circle"></i> <?= htmlspecialchars($exp['title'], ENT_QUOTES, 'UTF-8') ?></h2>
            <span class="badge <?= $statusCls ?>"><?= htmlspecialchars($exp['status'], ENT_QUOTES, 'UTF-8') ?></span>
        </div>

        <?php if (!empty($exp['description'])): ?>
        <div style="margin-bottom:1.25rem">
            <h3 style="font-size:.85rem;font-weight:600;color:var(--muted);text-transform:uppercase;letter-spacing:.05em;margin-bottom:.5rem">Description</h3>
            <p style="line-height:1.7;white-space:pre-wrap"><?= htmlspecialchars($exp['description'], ENT_QUOTES, 'UTF-8') ?></p>
        </div>
        <?php endif; ?>

        <?php if (!empty($exp['results'])): ?>
        <div style="margin-bottom:1.25rem">
            <h3 style="font-size:.85rem;font-weight:600;color:var(--muted);text-transform:uppercase;letter-spacing:.05em;margin-bottom:.5rem">Results / Findings</h3>
            <div style="background:#f8fafc;border-left:3px solid var(--success);padding:.85rem 1rem;border-radius:0 var(--radius) var(--radius) 0;line-height:1.7;white-space:pre-wrap">
                <?= htmlspecialchars($exp['results'], ENT_QUOTES, 'UTF-8') ?>
            </div>
        </div>
        <?php endif; ?>

        <?php if (!empty($exp['notes'])): ?>
        <div>
            <h3 style="font-size:.85rem;font-weight:600;color:var(--muted);text-transform:uppercase;letter-spacing:.05em;margin-bottom:.5rem">Notes</h3>
            <p style="line-height:1.7;white-space:pre-wrap;color:var(--muted)"><?= htmlspecialchars($exp['notes'], ENT_QUOTES, 'UTF-8') ?></p>
        </div>
        <?php endif; ?>

        <?php if (empty($exp['description']) && empty($exp['results']) && empty($exp['notes'])): ?>
            <div class="empty-state" style="padding:1.5rem"><i class="fas fa-file-alt"></i><p>No additional details recorded.</p></div>
        <?php endif; ?>
    </div>

    <!-- Linked Equipment -->
    <div class="card">
        <div class="card-header">
            <h2><i class="fas fa-flask"></i> Equipment Used</h2>
            <a href="<?= BASE_URL ?>/pages/experiments.php?edit=<?= $exp['id'] ?>" class="btn btn-sm btn-secondary">Edit Links</a>
        </div>
        <?php if (empty($linkedEquipment)): ?>
            <div class="empty-state" style="padding:1.5rem"><i class="fas fa-flask"></i><p>No equipment linked to this experiment.</p></div>
        <?php else: ?>
        <div class="table-responsive">
            <table>
                <thead><tr><th>Name</th><th>Category</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($linkedEquipment as $eq): ?>
                    <tr>
                        <td><a href="<?= BASE_URL ?>/pages/view_equipment.php?id=<?= $eq['id'] ?>"><strong><?= htmlspecialchars($eq['name'], ENT_QUOTES, 'UTF-8') ?></strong></a></td>
                        <td><?= htmlspecialchars($eq['category'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td>
                            <?php
                            $eqMap = ['Available'=>'badge-success','In Use'=>'badge-info','Maintenance'=>'badge-warning','Retired'=>'badge-secondary'];
                            echo '<span class="badge '.($eqMap[$eq['status']]??'badge-secondary').'">'.htmlspecialchars($eq['status'],ENT_QUOTES,'UTF-8').'</span>';
                            ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
    </div><!-- end left column -->

    <!-- Sidebar Meta -->
    <div style="display:flex;flex-direction:column;gap:1rem">
        <div class="card">
            <div class="card-header"><h2><i class="fas fa-tag"></i> Details</h2></div>
            <dl style="display:grid;gap:.65rem;font-size:.88rem">
                <div>
                    <dt style="font-weight:600;color:var(--muted);font-size:.78rem;text-transform:uppercase">Researcher</dt>
                    <dd><?= htmlspecialchars($exp['researcher_name'] ?? '—', ENT_QUOTES, 'UTF-8') ?></dd>
                </div>
                <div>
                    <dt style="font-weight:600;color:var(--muted);font-size:.78rem;text-transform:uppercase">Start Date</dt>
                    <dd><?= htmlspecialchars($exp['start_date'], ENT_QUOTES, 'UTF-8') ?></dd>
                </div>
                <div>
                    <dt style="font-weight:600;color:var(--muted);font-size:.78rem;text-transform:uppercase">End Date</dt>
                    <dd><?= htmlspecialchars($exp['end_date'] ?? '—', ENT_QUOTES, 'UTF-8') ?></dd>
                </div>
                <div>
                    <dt style="font-weight:600;color:var(--muted);font-size:.78rem;text-transform:uppercase">Status</dt>
                    <dd><span class="badge <?= $statusCls ?>"><?= htmlspecialchars($exp['status'], ENT_QUOTES, 'UTF-8') ?></span></dd>
                </div>
                <div>
                    <dt style="font-weight:600;color:var(--muted);font-size:.78rem;text-transform:uppercase">Created</dt>
                    <dd><?= !empty($exp['created_at']) ? date('M j, Y', strtotime($exp['created_at'])) : '—' ?></dd>
                </div>
                <div>
                    <dt style="font-weight:600;color:var(--muted);font-size:.78rem;text-transform:uppercase">Last Updated</dt>
                    <dd><?= !empty($exp['updated_at']) ? date('M j, Y', strtotime($exp['updated_at'])) : '—' ?></dd>
                </div>
            </dl>
        </div>

        <!-- Quick Actions -->
        <div class="card">
            <div class="card-header"><h2><i class="fas fa-bolt"></i> Actions</h2></div>
            <div style="display:flex;flex-direction:column;gap:.5rem">
                <a href="<?= BASE_URL ?>/pages/experiments.php?edit=<?= $exp['id'] ?>" class="btn btn-warning" style="justify-content:center">
                    <i class="fas fa-edit"></i> Edit Experiment
                </a>
                <form method="POST" action="<?= BASE_URL ?>/pages/experiments.php">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= $exp['id'] ?>">
                    <button type="submit" class="btn btn-danger" style="width:100%;justify-content:center"
                            data-confirm="Permanently delete this experiment?">
                        <i class="fas fa-trash"></i> Delete
                    </button>
                </form>
                <a href="<?= BASE_URL ?>/pages/experiments.php" class="btn btn-secondary" style="justify-content:center">
                    <i class="fas fa-list"></i> All Experiments
                </a>
            </div>
        </div>
    </div>

</div>

<style>
@media (max-width: 768px) {
    div[style*="grid-template-columns:2fr 1fr"] { grid-template-columns: 1fr !important; }
}
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

