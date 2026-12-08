
<?php
require_once __DIR__ . '/../includes/auth_check.php';
$auth = new AuthController();
$auth->requireRole('Patient');

require_once __DIR__ . '/../models/Patient.php';
$patientModel = new Patient();

$userId  = (int)$_SESSION['user_id'];
$patient = $patientModel->getByUserId($userId);
if (!$patient) { $patientModel->createOrUpdate($userId, []); $patient = $patientModel->getByUserId($userId); }
if (!$patient) { die('<p style="font-family:sans-serif;padding:2rem;color:red">Error: Could not load patient profile. Please contact the administrator.</p>'); }
$patientId = (int)$patient['id'];

$results   = $patientModel->getReleasedResultsByPatient($patientId);
$pageTitle = 'My Lab Results';

function interpBadge(string $s): string {
    $map = ['Normal'=>'badge-success','Abnormal Low'=>'badge-warning','Abnormal High'=>'badge-danger','Critical'=>'badge-danger'];
    return '<span class="badge '.($map[$s]??'badge-secondary').'">'.htmlspecialchars($s,ENT_QUOTES,'UTF-8').'</span>';
}
?>
<?php require_once __DIR__ . '/../includes/header.php'; ?>

<div class="page-header">
    <h1><i class="fas fa-file-medical-alt"></i> My Lab Results</h1>
    <a href="<?= BASE_URL ?>/pages/patient_dashboard.php" class="btn btn-secondary">
        <i class="fas fa-arrow-left"></i> Dashboard
    </a>
</div>

<?php if (empty($results)): ?>
    <div class="card">
        <div class="empty-state">
            <i class="fas fa-file-medical-alt"></i>
            <p>No results available yet. Results will appear here once your tests are completed and released by the lab.</p>
        </div>
    </div>
<?php else: ?>

<div class="filter-bar">
    <input type="text" id="tableSearch" placeholder="Search results...">
    <select id="interpFilter">
        <option value="">All Interpretations</option>
        <option value="normal">Normal</option>
        <option value="abnormal">Abnormal</option>
        <option value="critical">Critical</option>
    </select>
</div>

<div style="display:flex;flex-direction:column;gap:1rem">
<?php foreach ($results as $res): ?>
<div class="card result-card" data-interp="<?= strtolower($res['interpretation']) ?>">
    <div style="display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:.75rem;margin-bottom:1rem;padding-bottom:.75rem;border-bottom:1px solid var(--border)">
        <div>
            <h3 style="font-size:1rem;font-weight:700;margin-bottom:.2rem">
                <?= htmlspecialchars($res['test_name'], ENT_QUOTES, 'UTF-8') ?>
                <?php if ($res['test_code']): ?>
                <code style="font-size:.72rem;background:#f1f5f9;padding:.1rem .4rem;border-radius:4px;margin-left:.35rem"><?= htmlspecialchars($res['test_code'], ENT_QUOTES, 'UTF-8') ?></code>
                <?php endif; ?>
            </h3>
            <span class="badge badge-secondary" style="font-size:.7rem"><?= htmlspecialchars($res['category'], ENT_QUOTES, 'UTF-8') ?></span>
        </div>
        <div style="text-align:right">
            <?= interpBadge($res['interpretation']) ?>
            <div style="font-size:.75rem;color:var(--muted);margin-top:.3rem">
                <i class="fas fa-calendar"></i> <?= date('M j, Y', strtotime($res['result_date'])) ?>
            </div>
        </div>
    </div>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:1rem">
        <div>
            <div style="font-size:.7rem;font-weight:700;text-transform:uppercase;color:var(--muted);margin-bottom:.3rem">Result</div>
            <div style="font-size:1.4rem;font-weight:800;color:<?= $res['interpretation']==='Normal'?'var(--success)':($res['interpretation']==='Critical'?'var(--danger)':'var(--warning)') ?>">
                <?= htmlspecialchars($res['result_value'], ENT_QUOTES, 'UTF-8') ?>
                <?php if ($res['unit']): ?>
                <span style="font-size:.85rem;font-weight:400;color:var(--muted)"><?= htmlspecialchars($res['unit'], ENT_QUOTES, 'UTF-8') ?></span>
                <?php endif; ?>
            </div>
        </div>
        <?php if ($res['normal_range']): ?>
        <div>
            <div style="font-size:.7rem;font-weight:700;text-transform:uppercase;color:var(--muted);margin-bottom:.3rem">Normal Range</div>
            <div style="font-size:.9rem;color:var(--text)"><?= htmlspecialchars($res['normal_range'], ENT_QUOTES, 'UTF-8') ?></div>
        </div>
        <?php endif; ?>
        <?php if ($res['performed_by_name']): ?>
        <div>
            <div style="font-size:.7rem;font-weight:700;text-transform:uppercase;color:var(--muted);margin-bottom:.3rem">Performed By</div>
            <div style="font-size:.9rem;color:var(--text)"><?= htmlspecialchars($res['performed_by_name'], ENT_QUOTES, 'UTF-8') ?></div>
        </div>
        <?php endif; ?>
        <div>
            <div style="font-size:.7rem;font-weight:700;text-transform:uppercase;color:var(--muted);margin-bottom:.3rem">Released</div>
            <div style="font-size:.9rem;color:var(--text)"><?= date('M j, Y g:i A', strtotime($res['released_at'])) ?></div>
        </div>
    </div>

    <?php if ($res['remarks']): ?>
    <div style="margin-top:.85rem;padding:.75rem;background:#f8fafc;border-left:3px solid var(--primary);border-radius:0 6px 6px 0;font-size:.85rem;line-height:1.6">
        <strong>Remarks:</strong> <?= htmlspecialchars($res['remarks'], ENT_QUOTES, 'UTF-8') ?>
    </div>
    <?php endif; ?>

    <?php if ($res['interpretation'] !== 'Normal'): ?>
    <div style="margin-top:.75rem;padding:.65rem .85rem;background:#fef9c3;border:1px solid #fde68a;border-radius:6px;font-size:.82rem;color:#92400e">
        <i class="fas fa-exclamation-triangle"></i>
        <strong>This result is outside the normal range.</strong> Please consult your doctor for interpretation and advice.
    </div>
    <?php endif; ?>
</div>
<?php endforeach; ?>
</div>

<script>
document.getElementById('interpFilter').addEventListener('change', function() {
    const v = this.value;
    document.querySelectorAll('.result-card').forEach(c => {
        if (!v) { c.style.display = ''; return; }
        const i = c.dataset.interp; // e.g. "normal", "abnormal low", "abnormal high", "critical"
        let show = false;
        if (v === 'normal')   show = (i === 'normal');
        if (v === 'abnormal') show = i.includes('abnormal');
        if (v === 'critical') show = (i === 'critical');
        c.style.display = show ? '' : 'none';
    });
});

// Table search
const srch = document.getElementById('tableSearch');
if (srch) {
    srch.addEventListener('input', function() {
        const q = this.value.toLowerCase();
        document.querySelectorAll('.result-card').forEach(c => {
            c.style.display = c.textContent.toLowerCase().includes(q) ? '' : 'none';
        });
    });
}
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
