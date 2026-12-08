<?php
/**
 * Patient — My Lab Tests
 * Request a test, view request history, browse test catalog
 */
require_once __DIR__ . '/../includes/auth_check.php';
$auth = new AuthController();
$auth->requireRole('Patient');

require_once __DIR__ . '/../models/Patient.php';
$patientModel = new Patient();

$userId  = (int)$_SESSION['user_id'];
$patient = $patientModel->getByUserId($userId);
if (!$patient) {
    $patientModel->createOrUpdate($userId, []);
    $patient = $patientModel->getByUserId($userId);
}
if (!$patient) {
    die('<p style="font-family:sans-serif;padding:2rem;color:red">Error: Could not load patient profile. Please contact the administrator.</p>');
}
$patientId = (int)$patient['id'];

/* ── Data ──────────────────────────────────────────────────────────────── */
$allTests = $patientModel->getAllTests();
$requests = $patientModel->getRequestsByPatient($patientId);

// Group tests by category
$testsByCategory = [];
foreach ($allTests as $t) {
    $testsByCategory[$t['category']][] = $t;
}
ksort($testsByCategory);

$pageTitle = 'My Lab Tests';
?>
<?php require_once __DIR__ . '/../includes/header.php'; ?>

<div class="page-header">
    <h1><i class="fas fa-flask"></i> My Lab Tests</h1>
    <a href="<?= BASE_URL ?>/pages/patient_dashboard.php" class="btn btn-secondary">
        <i class="fas fa-arrow-left"></i> Dashboard
    </a>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:1.25rem;align-items:start">

    <!-- ── Request a Test ─────────────────────────────────────────────── -->
    <div class="card">
        <div class="card-header">
            <h2><i class="fas fa-plus-circle"></i> Request a Lab Test</h2>
        </div>

        <div class="alert alert-info" style="margin-bottom:1rem">
            <i class="fas fa-info-circle"></i>
            <div>
                <strong>Lab tests are ordered by your doctor.</strong><br>
                <span style="font-size:.85rem">Please visit your doctor for a consultation. Your doctor will order the required lab tests on your behalf. You can view your test history and results below.</span>
            </div>
        </div>

        <div style="text-align:center;padding:1.5rem 0">
            <i class="fas fa-user-md" style="font-size:3rem;color:#a78bfa;opacity:.6;display:block;margin-bottom:.75rem"></i>
            <p style="color:var(--muted);font-size:.9rem">Your doctor will order lab tests after your consultation.</p>
        </div>
    </div>

    <!-- ── My Test Requests ───────────────────────────────────────────── -->
    <div class="card">
        <div class="card-header">
            <h2><i class="fas fa-list-alt"></i> My Test Requests</h2>
            <span style="color:var(--muted);font-size:.82rem"><?= count($requests) ?> total</span>
        </div>

        <?php if (empty($requests)): ?>
            <div class="empty-state">
                <i class="fas fa-flask"></i>
                <p>No test requests yet.<br>Use the form to request your first test.</p>
            </div>
        <?php else: ?>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Test</th>
                        <th>Date</th>
                        <th>Priority</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                $priorityBadge = ['Routine' => 'badge-secondary', 'Urgent' => 'badge-warning', 'STAT' => 'badge-danger'];
                $statusBadge   = [
                    'Pending'          => 'badge-warning',
                    'Sample Collected' => 'badge-info',
                    'Processing'       => 'badge-info',
                    'Completed'        => 'badge-success',
                    'Cancelled'        => 'badge-danger',
                ];
                foreach ($requests as $r):
                ?>
                <tr>
                    <td>
                        <strong><?= htmlspecialchars($r['test_name'], ENT_QUOTES, 'UTF-8') ?></strong>
                        <small style="color:var(--muted);display:block">
                            <?= htmlspecialchars($r['category'], ENT_QUOTES, 'UTF-8') ?>
                            <?php if (!empty($r['test_code'])): ?>
                            &middot; <code style="font-size:.7rem"><?= htmlspecialchars($r['test_code'], ENT_QUOTES, 'UTF-8') ?></code>
                            <?php endif; ?>
                        </small>
                    </td>
                    <td style="font-size:.82rem;white-space:nowrap">
                        <?= date('M j, Y', strtotime($r['request_date'])) ?>
                    </td>
                    <td>
                        <span class="badge <?= $priorityBadge[$r['priority']] ?? 'badge-secondary' ?>">
                            <?= htmlspecialchars($r['priority'], ENT_QUOTES, 'UTF-8') ?>
                        </span>
                    </td>
                    <td>
                        <span class="badge <?= $statusBadge[$r['status']] ?? 'badge-secondary' ?>">
                            <?= htmlspecialchars($r['status'], ENT_QUOTES, 'UTF-8') ?>
                        </span>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>

</div>

<!-- ── Available Tests Catalog ─────────────────────────────────────────── -->
<div class="card" style="margin-top:1.25rem">
    <div class="card-header">
        <h2><i class="fas fa-book-medical"></i> Available Tests Catalog</h2>
        <input type="text" id="catalogSearch"
               placeholder="&#xf002; Search tests..."
               style="padding:.45rem .85rem;border:1px solid var(--border);border-radius:6px;font-size:.85rem;min-width:220px">
    </div>

    <?php foreach ($testsByCategory as $cat => $tests): ?>
    <div class="catalog-section" data-section="<?= strtolower(htmlspecialchars($cat, ENT_QUOTES, 'UTF-8')) ?>">
        <h3 style="font-size:.78rem;font-weight:700;text-transform:uppercase;letter-spacing:.07em;
                   color:var(--muted);padding:.6rem 0 .5rem;border-bottom:1px solid var(--border);margin-bottom:.75rem">
            <i class="fas fa-tag" style="margin-right:.4rem;color:var(--primary)"></i>
            <?= htmlspecialchars($cat, ENT_QUOTES, 'UTF-8') ?>
            <span style="font-weight:400;margin-left:.4rem">(<?= count($tests) ?>)</span>
        </h3>
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(270px,1fr));gap:.85rem;margin-bottom:1.25rem">
            <?php foreach ($tests as $t): ?>
            <div class="catalog-card"
                 data-name="<?= strtolower(htmlspecialchars($t['name'], ENT_QUOTES, 'UTF-8')) ?>"
                 data-code="<?= strtolower(htmlspecialchars($t['code'] ?? '', ENT_QUOTES, 'UTF-8')) ?>"
                 data-cat="<?= strtolower(htmlspecialchars($cat, ENT_QUOTES, 'UTF-8')) ?>">

                <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:.5rem;margin-bottom:.4rem">
                    <div>
                        <strong style="font-size:.88rem">
                            <?= htmlspecialchars($t['name'], ENT_QUOTES, 'UTF-8') ?>
                        </strong>
                        <?php if (!empty($t['code'])): ?>
                        <code style="font-size:.68rem;background:var(--bg3,#f1f5f9);padding:.1rem .3rem;border-radius:3px;margin-left:.3rem;color:var(--primary)">
                            <?= htmlspecialchars($t['code'], ENT_QUOTES, 'UTF-8') ?>
                        </code>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if (!empty($t['description'])): ?>
                <p style="font-size:.78rem;color:var(--muted);margin:.3rem 0 .55rem;line-height:1.5">
                    <?= htmlspecialchars($t['description'], ENT_QUOTES, 'UTF-8') ?>
                </p>
                <?php endif; ?>

                <div style="display:flex;flex-wrap:wrap;gap:.6rem .9rem;font-size:.75rem;color:var(--muted);border-top:1px solid var(--border);padding-top:.5rem;margin-top:.3rem">
                    <?php if (!empty($t['turnaround'])): ?>
                    <span title="Turnaround time">
                        <i class="fas fa-clock" style="color:var(--info,#0891b2)"></i>
                        <?= htmlspecialchars($t['turnaround'], ENT_QUOTES, 'UTF-8') ?>
                    </span>
                    <?php endif; ?>
                    <?php if (!empty($t['price'])): ?>
                    <span title="Price">
                        <i class="fas fa-tag" style="color:var(--success,#16a34a)"></i>
                        ETB <?= number_format((float)$t['price'], 2) ?>
                    </span>
                    <?php endif; ?>
                    <?php if (!empty($t['normal_range'])): ?>
                    <span title="Normal range">
                        <i class="fas fa-ruler-horizontal" style="color:var(--warning,#d97706)"></i>
                        <?= htmlspecialchars($t['normal_range'], ENT_QUOTES, 'UTF-8') ?>
                        <?php if (!empty($t['unit'])): ?>
                        <em style="color:var(--muted)"><?= htmlspecialchars($t['unit'], ENT_QUOTES, 'UTF-8') ?></em>
                        <?php endif; ?>
                    </span>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<style>
.catalog-card {
    border: 1px solid var(--border);
    border-radius: 8px;
    padding: .85rem;
    background: var(--card, #fff);
    transition: border-color .2s, box-shadow .2s, transform .15s;
}
.catalog-card:hover {
    border-color: var(--primary, #1a6fc4);
    box-shadow: 0 3px 12px rgba(26,111,196,.12);
    transform: translateY(-2px);
}
</style>

<script>
/* ── Catalog search ── */
document.getElementById('catalogSearch').addEventListener('input', function () {
    const q = this.value.toLowerCase().trim();

    document.querySelectorAll('.catalog-section').forEach(section => {
        let sectionVisible = false;

        section.querySelectorAll('.catalog-card').forEach(card => {
            const match = !q
                || card.dataset.name.includes(q)
                || card.dataset.code.includes(q)
                || card.dataset.cat.includes(q);
            card.style.display = match ? '' : 'none';
            if (match) sectionVisible = true;
        });

        section.style.display = sectionVisible ? '' : 'none';
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
