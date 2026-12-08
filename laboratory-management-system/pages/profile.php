<?php
require_once __DIR__ . '/../includes/auth_check.php';
$auth = new AuthController();
$auth->requireLogin();

require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/AuditLog.php';
require_once __DIR__ . '/../models/Experiment.php';
require_once __DIR__ . '/../models/Schedule.php';

$userModel  = new User();
$auditModel = new AuditLog();
$expModel   = new Experiment();
$schedModel = new Schedule();

$userId  = (int)$_SESSION['user_id'];
$profile = $userModel->getById($userId);

$message = '';
$msgType = 'success';

/* ── Handle POST ─────────────────────────────────────────── */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';

    /* Update profile info */
    if ($action === 'update_profile') {
        $fullName = trim($_POST['full_name'] ?? '');
        $email    = trim($_POST['email']     ?? '');

        if (empty($fullName)) {
            $message = 'Full name is required.';
            $msgType = 'danger';
        } elseif (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $message = 'Please enter a valid email address.';
            $msgType = 'danger';
        } else {
            $userModel->update($userId, [
                'full_name' => $fullName,
                'role'      => $profile['role'],
                'email'     => $email ?: null,
            ]);
            $_SESSION['user_name'] = $fullName;
            $message = 'Profile updated successfully.';
            $profile = $userModel->getById($userId);
            $auditModel->log('update', 'users', $userId, 'Updated own profile');
        }

    /* Change password */
    } elseif ($action === 'change_password') {
        $current = $_POST['current_password'] ?? '';
        $new     = $_POST['new_password']     ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        $row  = $userModel->findByUsernameOrEmail($profile['username']);
        $hash = $row['password_hash'] ?? '';
        $currentValid = password_verify($current, $hash)
            || (!str_starts_with($hash, '$2') && $hash === $current);

        if (!$currentValid) {
            $message = 'Current password is incorrect.';
            $msgType = 'danger';
        } elseif (strlen($new) < 6) {
            $message = 'New password must be at least 6 characters.';
            $msgType = 'danger';
        } elseif ($new !== $confirm) {
            $message = 'New passwords do not match.';
            $msgType = 'danger';
        } else {
            $userModel->updatePassword($userId, password_hash($new, PASSWORD_BCRYPT));
            $message = 'Password changed successfully.';
            $auditModel->log('update', 'users', $userId, 'Changed own password');
        }
    }
}

/* ── Activity data ───────────────────────────────────────── */
$role = $_SESSION['user_role'] ?? '';

// Experiment count (researchers only, admins see all)
$myExpCount = 0;
if ($role === 'Researcher') {
    $myExpCount = $expModel->countByResearcher($userId);
} elseif ($role === 'Admin') {
    $myExpCount = $expModel->countAll();
}

// My schedules count
$allSchedules = $schedModel->getAll();
$mySchedules  = array_filter($allSchedules, fn($s) => (int)$s['booked_by'] === $userId);
$mySchedCount = count($mySchedules);

// Upcoming schedules for this user
$upcomingMySchedules = array_filter($mySchedules, function($s) {
    return $s['scheduled_date'] >= date('Y-m-d') && $s['status'] === 'Scheduled';
});
usort($upcomingMySchedules, fn($a,$b) => strcmp($a['scheduled_date'], $b['scheduled_date']));
$upcomingMySchedules = array_slice(array_values($upcomingMySchedules), 0, 5);

// Recent activity from audit log for this user
$recentActivity = $auditModel->getByUser($userId, 8);

// Member since
$memberSince = date('F j, Y', strtotime($profile['created_at'] ?? 'now'));

$pageTitle = 'My Profile';
$roleColors = [
    'Admin'      => ['badge' => 'badge-danger',  'bg' => '#fee2e2', 'color' => '#b91c1c', 'icon' => 'fa-user-shield'],
    'Researcher' => ['badge' => 'badge-info',    'bg' => '#e0f2fe', 'color' => '#0369a1', 'icon' => 'fa-user-graduate'],
    'Technician' => ['badge' => 'badge-success', 'bg' => '#dcfce7', 'color' => '#15803d', 'icon' => 'fa-user-cog'],
];
$rc = $roleColors[$role] ?? ['badge' => 'badge-secondary', 'bg' => '#f1f5f9', 'color' => '#475569', 'icon' => 'fa-user'];

/* ── Action icon helper ──────────────────────────────────── */
function actionIcon(string $action): string {
    $map = [
        'login'  => ['fa-sign-in-alt',  '#16a34a'],
        'logout' => ['fa-sign-out-alt', '#64748b'],
        'create' => ['fa-plus-circle',  '#0891b2'],
        'update' => ['fa-edit',         '#d97706'],
        'delete' => ['fa-trash',        '#dc2626'],
    ];
    [$icon, $color] = $map[strtolower($action)] ?? ['fa-circle', '#94a3b8'];
    return "<i class='fas {$icon}' style='color:{$color};width:14px'></i>";
}
?>
<?php require_once __DIR__ . '/../includes/header.php'; ?>

<div class="page-header">
    <h1><i class="fas fa-user-circle"></i> My Profile</h1>
    <span style="color:var(--muted);font-size:.88rem">
        Manage your account information and security settings
    </span>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?= $msgType ?>" data-auto-dismiss>
        <i class="fas fa-<?= $msgType === 'success' ? 'check-circle' : 'exclamation-circle' ?>"></i>
        <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
    </div>
<?php endif; ?>

<div class="profile-layout">

    <!-- ── LEFT COLUMN ──────────────────────────────────── -->
    <div class="profile-left">

        <!-- Identity Card -->
        <div class="card profile-id-card">
            <div class="profile-avatar-wrap">
                <div class="profile-avatar" style="background:<?= $rc['bg'] ?>;color:<?= $rc['color'] ?>">
                    <?= strtoupper(mb_substr($profile['full_name'], 0, 1)) ?>
                </div>
                <div class="profile-avatar-role" style="background:<?= $rc['color'] ?>">
                    <i class="fas <?= $rc['icon'] ?>"></i>
                </div>
            </div>
            <h2 class="profile-name"><?= htmlspecialchars($profile['full_name'], ENT_QUOTES, 'UTF-8') ?></h2>
            <p class="profile-username">@<?= htmlspecialchars($profile['username'], ENT_QUOTES, 'UTF-8') ?></p>
            <span class="badge <?= $rc['badge'] ?>" style="font-size:.8rem;padding:.3rem .9rem">
                <i class="fas <?= $rc['icon'] ?>"></i> <?= $role ?>
            </span>

            <div class="profile-meta">
                <?php if (!empty($profile['email'])): ?>
                <div class="profile-meta-row">
                    <i class="fas fa-envelope"></i>
                    <a href="mailto:<?= htmlspecialchars($profile['email'], ENT_QUOTES, 'UTF-8') ?>">
                        <?= htmlspecialchars($profile['email'], ENT_QUOTES, 'UTF-8') ?>
                    </a>
                </div>
                <?php endif; ?>
                <div class="profile-meta-row">
                    <i class="fas fa-calendar-plus"></i>
                    <span>Member since <?= $memberSince ?></span>
                </div>
                <div class="profile-meta-row">
                    <i class="fas fa-id-badge"></i>
                    <span>User ID #<?= $userId ?></span>
                </div>
            </div>
        </div>

        <!-- Quick Stats -->
        <div class="card" style="margin-top:1rem">
            <div class="card-header">
                <h2><i class="fas fa-chart-bar"></i> My Activity</h2>
            </div>
            <div class="profile-stats">
                <?php if ($role !== 'Technician'): ?>
                <div class="profile-stat-item">
                    <div class="profile-stat-val" style="color:var(--info)"><?= $myExpCount ?></div>
                    <div class="profile-stat-lbl">
                        <?= $role === 'Admin' ? 'Total Experiments' : 'My Experiments' ?>
                    </div>
                </div>
                <?php endif; ?>
                <div class="profile-stat-item">
                    <div class="profile-stat-val" style="color:var(--warning)"><?= $mySchedCount ?></div>
                    <div class="profile-stat-lbl">My Schedules</div>
                </div>
                <div class="profile-stat-item">
                    <div class="profile-stat-val" style="color:var(--success)"><?= count($upcomingMySchedules) ?></div>
                    <div class="profile-stat-lbl">Upcoming</div>
                </div>
            </div>
        </div>

        <!-- Upcoming Schedules -->
        <?php if (!empty($upcomingMySchedules)): ?>
        <div class="card" style="margin-top:1rem">
            <div class="card-header">
                <h2><i class="fas fa-calendar-check"></i> Upcoming Schedules</h2>
                <a href="<?= BASE_URL ?>/pages/lab_schedule.php" class="btn btn-sm btn-secondary">View All</a>
            </div>
            <ul class="upcoming-list">
                <?php foreach ($upcomingMySchedules as $s): ?>
                <li class="upcoming-item">
                    <div class="upcoming-date">
                        <span class="upcoming-day"><?= date('d', strtotime($s['scheduled_date'])) ?></span>
                        <span class="upcoming-mon"><?= date('M', strtotime($s['scheduled_date'])) ?></span>
                    </div>
                    <div class="upcoming-info">
                        <strong><?= htmlspecialchars($s['title'], ENT_QUOTES, 'UTF-8') ?></strong>
                        <span>
                            <?= date('g:i A', strtotime($s['start_time'])) ?> – <?= date('g:i A', strtotime($s['end_time'])) ?>
                            <?php if (!empty($s['equipment_name'])): ?>
                                &middot; <?= htmlspecialchars($s['equipment_name'], ENT_QUOTES, 'UTF-8') ?>
                            <?php endif; ?>
                        </span>
                    </div>
                </li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>

    </div>

    <!-- ── RIGHT COLUMN ─────────────────────────────────── -->
    <div class="profile-right">

        <!-- Edit Profile -->
        <div class="card">
            <div class="card-header">
                <h2><i class="fas fa-id-card"></i> Edit Profile</h2>
            </div>
            <form method="POST" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update_profile">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="full_name">Full Name <span class="req">*</span></label>
                        <input type="text" id="full_name" name="full_name" required
                               value="<?= htmlspecialchars($profile['full_name'], ENT_QUOTES, 'UTF-8') ?>"
                               placeholder="Your full name">
                    </div>
                    <div class="form-group">
                        <label>Username</label>
                        <input type="text" value="<?= htmlspecialchars($profile['username'], ENT_QUOTES, 'UTF-8') ?>"
                               disabled class="input-disabled">
                        <small class="field-hint">Username cannot be changed.</small>
                    </div>
                    <div class="form-group">
                        <label>Role</label>
                        <input type="text" value="<?= htmlspecialchars($role, ENT_QUOTES, 'UTF-8') ?>"
                               disabled class="input-disabled">
                        <small class="field-hint">Role is assigned by an administrator.</small>
                    </div>
                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <input type="email" id="email" name="email"
                               value="<?= htmlspecialchars($profile['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                               placeholder="your@email.com">
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Save Changes
                    </button>
                </div>
            </form>
        </div>

        <!-- Change Password -->
        <div class="card" style="margin-top:1rem">
            <div class="card-header">
                <h2><i class="fas fa-lock"></i> Change Password</h2>
            </div>
            <form method="POST" novalidate id="pwdForm">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="change_password">
                <div class="form-grid">
                    <div class="form-group form-full">
                        <label for="current_password">Current Password <span class="req">*</span></label>
                        <div class="input-eye-wrap">
                            <input type="password" id="current_password" name="current_password"
                                   required placeholder="Enter your current password"
                                   autocomplete="current-password">
                            <button type="button" class="eye-btn" onclick="togglePwd('current_password',this)" tabindex="-1">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="new_password">New Password <span class="req">*</span></label>
                        <div class="input-eye-wrap">
                            <input type="password" id="new_password" name="new_password"
                                   required placeholder="Min. 6 characters"
                                   autocomplete="new-password" minlength="6">
                            <button type="button" class="eye-btn" onclick="togglePwd('new_password',this)" tabindex="-1">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        <!-- Strength bar -->
                        <div class="pwd-strength-wrap" id="strengthWrap" style="display:none">
                            <div class="pwd-strength-bar" id="strengthBar"></div>
                            <span class="pwd-strength-label" id="strengthLabel"></span>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="confirm_password">Confirm New Password <span class="req">*</span></label>
                        <div class="input-eye-wrap">
                            <input type="password" id="confirm_password" name="confirm_password"
                                   required placeholder="Repeat new password"
                                   autocomplete="new-password" minlength="6">
                            <button type="button" class="eye-btn" onclick="togglePwd('confirm_password',this)" tabindex="-1">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        <small class="field-hint" id="matchHint"></small>
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-warning">
                        <i class="fas fa-key"></i> Change Password
                    </button>
                </div>
            </form>
        </div>

        <!-- Recent Activity -->
        <div class="card" style="margin-top:1rem">
            <div class="card-header">
                <h2><i class="fas fa-history"></i> Recent Activity</h2>
                <?php if ($role === 'Admin'): ?>
                    <a href="<?= BASE_URL ?>/pages/audit_log.php" class="btn btn-sm btn-secondary">Full Log</a>
                <?php endif; ?>
            </div>
            <?php if (empty($recentActivity)): ?>
                <div class="empty-state" style="padding:2rem 1rem">
                    <i class="fas fa-history"></i>
                    <p>No activity recorded yet.</p>
                </div>
            <?php else: ?>
            <ul class="activity-list">
                <?php foreach ($recentActivity as $log): ?>
                <li class="activity-item">
                    <div class="activity-icon"><?= actionIcon($log['action']) ?></div>
                    <div class="activity-body">
                        <span class="activity-desc">
                            <?= htmlspecialchars(ucfirst($log['action']), ENT_QUOTES, 'UTF-8') ?>
                            <strong><?= htmlspecialchars($log['entity'], ENT_QUOTES, 'UTF-8') ?></strong>
                            <?php if (!empty($log['description'])): ?>
                                — <?= htmlspecialchars($log['description'], ENT_QUOTES, 'UTF-8') ?>
                            <?php endif; ?>
                        </span>
                        <span class="activity-time">
                            <i class="fas fa-clock"></i>
                            <?= date('M j, Y g:i A', strtotime($log['created_at'])) ?>
                        </span>
                    </div>
                </li>
                <?php endforeach; ?>
            </ul>
            <?php endif; ?>
        </div>

    </div>
</div>

<!-- ── Styles ─────────────────────────────────────────────── -->
<style>
.req { color: var(--danger); }

/* Layout */
.profile-layout {
    display: grid;
    grid-template-columns: 300px 1fr;
    gap: 1.25rem;
    align-items: start;
}
@media (max-width: 900px) {
    .profile-layout { grid-template-columns: 1fr; }
}

/* Identity card */
.profile-id-card { text-align: center; padding: 2rem 1.5rem 1.5rem; }
.profile-avatar-wrap { position: relative; display: inline-block; margin-bottom: 1rem; }
.profile-avatar {
    width: 90px; height: 90px; border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    font-size: 2.4rem; font-weight: 700;
    border: 3px solid #fff;
    box-shadow: 0 4px 14px rgba(0,0,0,.12);
}
.profile-avatar-role {
    position: absolute; bottom: 2px; right: 2px;
    width: 26px; height: 26px; border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    color: #fff; font-size: .7rem;
    border: 2px solid #fff;
    box-shadow: 0 2px 6px rgba(0,0,0,.2);
}
.profile-name { font-size: 1.15rem; font-weight: 700; margin-bottom: .2rem; }
.profile-username { color: var(--muted); font-size: .85rem; margin-bottom: .6rem; }
.profile-meta { margin-top: 1.25rem; text-align: left; display: flex; flex-direction: column; gap: .55rem; }
.profile-meta-row { display: flex; align-items: center; gap: .6rem; font-size: .85rem; color: var(--muted); }
.profile-meta-row i { width: 16px; color: var(--primary); flex-shrink: 0; }
.profile-meta-row a { color: var(--primary); }

/* Stats */
.profile-stats { display: flex; gap: 0; }
.profile-stat-item {
    flex: 1; text-align: center; padding: 1rem .5rem;
    border-right: 1px solid var(--border);
}
.profile-stat-item:last-child { border-right: none; }
.profile-stat-val { font-size: 1.7rem; font-weight: 700; line-height: 1; }
.profile-stat-lbl { font-size: .75rem; color: var(--muted); margin-top: .25rem; }

/* Upcoming list */
.upcoming-list { list-style: none; padding: 0; margin: 0; }
.upcoming-item {
    display: flex; align-items: center; gap: .85rem;
    padding: .7rem 0; border-bottom: 1px solid #f1f5f9;
}
.upcoming-item:last-child { border-bottom: none; }
.upcoming-date {
    min-width: 42px; text-align: center;
    background: var(--primary); color: #fff;
    border-radius: var(--radius); padding: .35rem .4rem;
    line-height: 1.1;
}
.upcoming-day { display: block; font-size: 1.1rem; font-weight: 700; }
.upcoming-mon { display: block; font-size: .65rem; text-transform: uppercase; opacity: .85; }
.upcoming-info { display: flex; flex-direction: column; gap: .15rem; font-size: .85rem; }
.upcoming-info strong { font-size: .9rem; }
.upcoming-info span { color: var(--muted); font-size: .78rem; }

/* Activity list */
.activity-list { list-style: none; padding: 0; margin: 0; }
.activity-item {
    display: flex; align-items: flex-start; gap: .75rem;
    padding: .7rem 0; border-bottom: 1px solid #f1f5f9;
}
.activity-item:last-child { border-bottom: none; }
.activity-icon {
    width: 28px; height: 28px; border-radius: 50%;
    background: #f8fafc; display: flex; align-items: center; justify-content: center;
    flex-shrink: 0; font-size: .8rem; margin-top: .1rem;
    border: 1px solid var(--border);
}
.activity-body { display: flex; flex-direction: column; gap: .2rem; font-size: .85rem; }
.activity-desc { color: var(--text); line-height: 1.4; }
.activity-time { color: var(--muted); font-size: .75rem; display: flex; align-items: center; gap: .3rem; }

/* Password eye toggle */
.input-eye-wrap { position: relative; display: flex; }
.input-eye-wrap input { flex: 1; padding-right: 2.5rem; }
.eye-btn {
    position: absolute; right: .5rem; top: 50%; transform: translateY(-50%);
    background: none; border: none; cursor: pointer; color: var(--muted);
    padding: .2rem; font-size: .9rem; line-height: 1;
}
.eye-btn:hover { color: var(--primary); }

/* Password strength */
.pwd-strength-wrap { display: flex; align-items: center; gap: .5rem; margin-top: .4rem; }
.pwd-strength-bar {
    flex: 1; height: 5px; border-radius: 99px;
    background: #e2e8f0; transition: background .3s, width .3s;
}
.pwd-strength-label { font-size: .75rem; font-weight: 600; white-space: nowrap; }

/* Disabled input */
.input-disabled { background: #f8fafc !important; color: var(--muted) !important; cursor: not-allowed; }
.field-hint { font-size: .78rem; color: var(--muted); margin-top: .15rem; display: block; }
</style>

<!-- ── Scripts ────────────────────────────────────────────── -->
<script>
/* Show/hide password */
function togglePwd(inputId, btn) {
    const input = document.getElementById(inputId);
    const icon  = btn.querySelector('i');
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.replace('fa-eye', 'fa-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.replace('fa-eye-slash', 'fa-eye');
    }
}

/* Password strength meter */
const newPwdInput = document.getElementById('new_password');
const strengthWrap = document.getElementById('strengthWrap');
const strengthBar  = document.getElementById('strengthBar');
const strengthLabel = document.getElementById('strengthLabel');

if (newPwdInput) {
    newPwdInput.addEventListener('input', () => {
        const val = newPwdInput.value;
        if (!val) { strengthWrap.style.display = 'none'; return; }
        strengthWrap.style.display = 'flex';

        let score = 0;
        if (val.length >= 6)  score++;
        if (val.length >= 10) score++;
        if (/[A-Z]/.test(val)) score++;
        if (/[0-9]/.test(val)) score++;
        if (/[^A-Za-z0-9]/.test(val)) score++;

        const levels = [
            { label: 'Very Weak', color: '#dc2626', width: '20%' },
            { label: 'Weak',      color: '#f97316', width: '40%' },
            { label: 'Fair',      color: '#eab308', width: '60%' },
            { label: 'Strong',    color: '#22c55e', width: '80%' },
            { label: 'Very Strong', color: '#16a34a', width: '100%' },
        ];
        const lvl = levels[Math.min(score, 4)];
        strengthBar.style.background = lvl.color;
        strengthBar.style.width = lvl.width;
        strengthLabel.textContent = lvl.label;
        strengthLabel.style.color = lvl.color;
    });
}

/* Confirm password match hint */
const confirmInput = document.getElementById('confirm_password');
const matchHint    = document.getElementById('matchHint');

if (confirmInput && newPwdInput) {
    function checkMatch() {
        if (!confirmInput.value) { matchHint.textContent = ''; return; }
        if (confirmInput.value === newPwdInput.value) {
            matchHint.textContent = '✓ Passwords match';
            matchHint.style.color = 'var(--success)';
        } else {
            matchHint.textContent = '✗ Passwords do not match';
            matchHint.style.color = 'var(--danger)';
        }
    }
    confirmInput.addEventListener('input', checkMatch);
    newPwdInput.addEventListener('input', checkMatch);
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
