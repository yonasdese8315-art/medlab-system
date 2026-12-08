<?php
require_once __DIR__ . '/../includes/auth_check.php';
$auth = new AuthController();
$auth->requireRole('Admin');

require_once __DIR__ . '/../models/AuditLog.php';
$auditModel = new AuditLog();

// Pagination
$perPage    = 20;
$page       = max(1, (int)($_GET['page'] ?? 1));
$total      = $auditModel->countAll();
$totalPages = max(1, (int) ceil($total / $perPage));
$logs       = $auditModel->getPaginated($page, $perPage);

$pageTitle = 'Audit Log';

$actionColors = [
    'create' => 'badge-success',
    'update' => 'badge-warning',
    'delete' => 'badge-danger',
    'login'  => 'badge-info',
    'logout' => 'badge-secondary',
];
?>
<?php require_once __DIR__ . '/../includes/header.php'; ?>

<div class="page-header">
    <h1><i class="fas fa-clipboard-list"></i> Audit Log</h1>
    <span style="color:var(--muted);font-size:.88rem"><?= $total ?> total entries</span>
</div>

<div class="card">
    <div class="card-header">
        <h2><i class="fas fa-history"></i> Activity History</h2>
        <span style="color:var(--muted);font-size:.85rem">Page <?= $page ?> of <?= max(1, $totalPages) ?></span>
    </div>
    <div class="filter-bar">
        <input type="text" id="tableSearch" placeholder="Search logs...">
    </div>
    <?php if (empty($logs)): ?>
        <div class="empty-state"><i class="fas fa-clipboard-list"></i><p>No audit log entries yet.</p></div>
    <?php else: ?>
    <div class="table-responsive">
        <table>
            <thead>
                <tr><th>#</th><th>Date / Time</th><th>User</th><th>Action</th><th>Entity</th><th>ID</th><th>Description</th><th>IP</th></tr>
            </thead>
            <tbody>
            <?php foreach ($logs as $i => $log): ?>
                <tr>
                    <td><?= ($page - 1) * $perPage + $i + 1 ?></td>
                    <td style="white-space:nowrap;font-size:.82rem"><?= htmlspecialchars($log['created_at'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($log['user_name'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                    <td>
                        <?php
                        $ac = $actionColors[strtolower($log['action'])] ?? 'badge-secondary';
                        echo '<span class="badge '.$ac.'">'.htmlspecialchars($log['action'],ENT_QUOTES,'UTF-8').'</span>';
                        ?>
                    </td>
                    <td><?= htmlspecialchars($log['entity'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= $log['entity_id'] ?? '—' ?></td>
                    <td style="max-width:250px;white-space:normal;font-size:.82rem">
                        <?= htmlspecialchars($log['description'] ?? '—', ENT_QUOTES, 'UTF-8') ?>
                    </td>
                    <td style="font-size:.78rem;color:var(--muted)"><?= htmlspecialchars($log['ip_address'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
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
.pagination { display:flex; gap:.4rem; align-items:center; padding:.75rem 0 .25rem; flex-wrap:wrap; }
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
