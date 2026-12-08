<?php
require_once __DIR__ . '/../includes/auth_check.php';
$auth = new AuthController();
$auth->requireRole('Admin');

require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/AuditLog.php';

$userModel  = new User();
$auditModel = new AuditLog();

$message = '';
$msgType = 'success';

/* ── Handle POST actions ─────────────────────────────────── */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';

    /* Create */
    if ($action === 'create') {
        $fullName = trim($_POST['full_name'] ?? '');
        $username = trim($_POST['username']  ?? '');
        $password = $_POST['password']       ?? '';
        $email    = trim($_POST['email']     ?? '');
        $role     = $_POST['role']           ?? 'Researcher';

        if (empty($username) || empty($password) || empty($fullName)) {
            $message = 'Full name, username, and password are required.';
            $msgType = 'danger';
        } elseif (!in_array($role, ['Admin','Researcher','Technician','Doctor'], true)) {
            $message = 'Invalid role selected.';
            $msgType = 'danger';
        } elseif (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $message = 'Please enter a valid email address.';
            $msgType = 'danger';
        } else {
            try {
                $hashed = password_hash($password, PASSWORD_BCRYPT);
                $userModel->create([
                    'full_name'     => $fullName,
                    'username'      => $username,
                    'password_hash' => $hashed,
                    'role'          => $role,
                    'email'         => $email ?: null,
                ]);
                $message = "User <strong>" . htmlspecialchars($username, ENT_QUOTES, 'UTF-8') . "</strong> created successfully.";
                $auditModel->log('create', 'users', null, 'Created user: ' . $username);
            } catch (PDOException $e) {
                $message = ($e->getCode() === '23000')
                    ? 'Username already exists. Please choose a different username.'
                    : 'An error occurred. Please try again.';
                $msgType = 'danger';
            }
        }

    /* Update */
    } elseif ($action === 'update' && isset($_POST['id'])) {
        $uid      = (int)$_POST['id'];
        $fullName = trim($_POST['full_name'] ?? '');
        $role     = $_POST['role']           ?? 'Researcher';
        $email    = trim($_POST['email']     ?? '');

        if (empty($fullName)) {
            $message = 'Full name is required.';
            $msgType = 'danger';
        } elseif (!in_array($role, ['Admin','Researcher','Technician','Doctor','Patient'], true)) {
            $message = 'Invalid role selected.';
            $msgType = 'danger';
        } elseif (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $message = 'Please enter a valid email address.';
            $msgType = 'danger';
        } else {
            $userModel->update($uid, [
                'full_name' => $fullName,
                'role'      => $role,
                'email'     => $email ?: null,
            ]);
            $message = 'User updated successfully.';
            $auditModel->log('update', 'users', $uid, 'Updated user ID: ' . $uid);
        }

    /* Reset Password */
    } elseif ($action === 'reset_password' && isset($_POST['id'])) {
        $uid      = (int)$_POST['id'];
        $newPass  = $_POST['new_password'] ?? '';
        $confirm  = $_POST['confirm_password'] ?? '';

        if (empty($newPass)) {
            $message = 'New password cannot be empty.';
            $msgType = 'danger';
        } elseif (strlen($newPass) < 6) {
            $message = 'Password must be at least 6 characters.';
            $msgType = 'danger';
        } elseif ($newPass !== $confirm) {
            $message = 'Passwords do not match.';
            $msgType = 'danger';
        } else {
            $hashed = password_hash($newPass, PASSWORD_BCRYPT);
            $userModel->updatePassword($uid, $hashed);
            $message = 'Password reset successfully.';
            $auditModel->log('update', 'users', $uid, 'Password reset for user ID: ' . $uid);
        }

    /* Delete */
    } elseif ($action === 'delete' && isset($_POST['id'])) {
        $uid = (int)$_POST['id'];
        if ($uid === (int)$_SESSION['user_id']) {
            $message = 'You cannot delete your own account.';
            $msgType = 'danger';
        } else {
            $u = $userModel->getById($uid);
            $userModel->delete($uid);
            $message = 'User <strong>' . htmlspecialchars($u['username'] ?? '', ENT_QUOTES, 'UTF-8') . '</strong> deleted.';
            $auditModel->log('delete', 'users', $uid, 'Deleted user: ' . ($u['username'] ?? $uid));
        }
    }
}

/* ── Edit record ─────────────────────────────────────────── */
$editRecord = null;
if (isset($_GET['edit'])) {
    $editRecord = $userModel->getById((int)$_GET['edit']);
}

/* ── Data ────────────────────────────────────────────────── */
// Fix any incorrectly cased roles in the database (run silently)
try {
    $db = getDB();
    $db->exec("UPDATE users SET role = 'Admin'      WHERE LOWER(role) = 'admin'      AND role != 'Admin'");
    $db->exec("UPDATE users SET role = 'Researcher' WHERE LOWER(role) = 'researcher' AND role != 'Researcher'");
    $db->exec("UPDATE users SET role = 'Technician' WHERE LOWER(role) = 'technician' AND role != 'Technician'");
    $db->exec("UPDATE users SET role = 'Patient'    WHERE LOWER(role) = 'patient'    AND role != 'Patient'");
} catch (Throwable $e) { /* ignore */ }

$users     = $userModel->getAll();
$pageTitle = 'User Management';
$roles     = ['Admin', 'Researcher', 'Technician', 'Doctor'];
$allRoles  = ['Admin', 'Researcher', 'Technician', 'Doctor', 'Patient'];

/* ── Role counts for stat cards ─────────────────────────── */
$roleCounts = ['Admin' => 0, 'Researcher' => 0, 'Technician' => 0, 'Doctor' => 0, 'Patient' => 0];
$roleNormMap = ['admin'=>'Admin','researcher'=>'Researcher','technician'=>'Technician','doctor'=>'Doctor','patient'=>'Patient'];
foreach ($users as $u) {
    $normalized = $roleNormMap[strtolower($u['role'] ?? '')] ?? 'Patient';
    if (in_array($normalized, ['Admin','Researcher','Technician','Doctor'])) {
        $roleCounts[$normalized]++;
    } else {
        $roleCounts['Patient']++;
    }
}

/* ── Role badge helper ───────────────────────────────────── */
function roleBadge(string $role): string {
    $normMap = ['admin'=>'Admin','researcher'=>'Researcher','technician'=>'Technician','doctor'=>'Doctor','patient'=>'Patient'];
    $role    = $normMap[strtolower($role)] ?? $role;
    $map = [
        'Admin'      => 'badge-danger',
        'Researcher' => 'badge-info',
        'Technician' => 'badge-success',
        'Doctor'     => 'badge-secondary',
        'Patient'    => 'badge-warning',
    ];
    $cls = $map[$role] ?? 'badge-secondary';
    return '<span class="badge ' . $cls . '">' . htmlspecialchars($role ?: '—', ENT_QUOTES, 'UTF-8') . '</span>';
}
?>
<?php require_once __DIR__ . '/../includes/header.php'; ?>

<div class="page-header">
    <h1><i class="fas fa-users-cog"></i> User Management</h1>
    <button class="btn btn-primary" onclick="toggleForm('addForm')">
        <i class="fas fa-user-plus"></i> Add New User
    </button>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?= $msgType ?>" data-auto-dismiss>
        <i class="fas fa-<?= $msgType === 'success' ? 'check-circle' : 'exclamation-circle' ?>"></i>
        <span><?= $message ?></span>
    </div>
<?php endif; ?>

<!-- ── Stat Cards ─────────────────────────────────────────── -->
<div class="stats-grid" style="grid-template-columns:repeat(auto-fit,minmax(180px,1fr));margin-bottom:1.5rem">
    <div class="stat-card blue">
        <div class="stat-icon"><i class="fas fa-users"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= count($users) ?></div>
            <div class="stat-label">Total Users</div>
        </div>
    </div>
    <div class="stat-card red">
        <div class="stat-icon"><i class="fas fa-user-shield"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= $roleCounts['Admin'] ?></div>
            <div class="stat-label">Admins</div>
        </div>
    </div>
    <div class="stat-card" style="border-color:var(--info)">
        <div class="stat-icon" style="color:var(--info)"><i class="fas fa-user-graduate"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= $roleCounts['Researcher'] ?></div>
            <div class="stat-label">Researchers</div>
        </div>
    </div>
    <div class="stat-card green">
        <div class="stat-icon"><i class="fas fa-user-cog"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= $roleCounts['Technician'] ?></div>
            <div class="stat-label">Technicians</div>
        </div>
    </div>
    <div class="stat-card" style="border-color:#a78bfa">
        <div class="stat-icon" style="color:#a78bfa"><i class="fas fa-user-md"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= $roleCounts['Doctor'] ?></div>
            <div class="stat-label">Doctors</div>
        </div>
    </div>
    <div class="stat-card orange">
        <div class="stat-icon"><i class="fas fa-user-injured"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= $roleCounts['Patient'] ?></div>
            <div class="stat-label">Patients</div>
        </div>
    </div>
</div>

<!-- ── Add User Form ──────────────────────────────────────── -->
<div id="addForm" class="card" style="margin-bottom:1.25rem;display:none">
    <div class="card-header">
        <h2><i class="fas fa-user-plus"></i> Create New User</h2>
        <button class="btn btn-sm btn-secondary" onclick="toggleForm('addForm')">
            <i class="fas fa-times"></i> Cancel
        </button>
    </div>
    <form method="POST" id="createUserForm" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create">
        <div class="form-grid">
            <div class="form-group">
                <label for="new_full_name">Full Name <span class="req">*</span></label>
                <input type="text" id="new_full_name" name="full_name" required
                       placeholder="e.g. Dr. Abebe Kebede"
                       value="<?= htmlspecialchars($_POST['full_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div class="form-group">
                <label for="new_username">Username <span class="req">*</span></label>
                <input type="text" id="new_username" name="username" required
                       placeholder="Login username" autocomplete="off"
                       value="<?= htmlspecialchars($_POST['username'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div class="form-group">
                <label for="new_password">Password <span class="req">*</span></label>
                <div class="input-eye-wrap">
                    <input type="password" id="new_password" name="password" required
                           placeholder="Min. 6 characters" autocomplete="new-password">
                    <button type="button" class="eye-btn" onclick="togglePwd('new_password',this)" tabindex="-1">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
                <small class="field-hint">Minimum 6 characters</small>
            </div>
            <div class="form-group">
                <label for="new_role">Role <span class="req">*</span></label>
                <select id="new_role" name="role">
                    <?php foreach ($roles as $r): ?>
                        <option value="<?= $r ?>" <?= (($_POST['role'] ?? 'Researcher') === $r) ? 'selected' : '' ?>>
                            <?= $r ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="new_email">Email Address</label>
                <input type="email" id="new_email" name="email"
                       placeholder="user@tibebe-ghion.edu.et"
                       value="<?= htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save"></i> Create User
            </button>
            <button type="button" class="btn btn-secondary" onclick="toggleForm('addForm')">
                <i class="fas fa-times"></i> Cancel
            </button>
        </div>
    </form>
</div>

<!-- ── Edit User Form ─────────────────────────────────────── -->
<?php if ($editRecord): ?>
<div class="card" style="margin-bottom:1.25rem" id="editSection">
    <div class="card-header">
        <h2><i class="fas fa-user-edit"></i>
            Editing: <?= htmlspecialchars($editRecord['full_name'], ENT_QUOTES, 'UTF-8') ?>
            <?= roleBadge($editRecord['role']) ?>
        </h2>
        <a href="users.php" class="btn btn-sm btn-secondary">
            <i class="fas fa-times"></i> Cancel
        </a>
    </div>

    <!-- Edit Details -->
    <form method="POST">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="update">
        <input type="hidden" name="id" value="<?= $editRecord['id'] ?>">
        <div class="form-grid">
            <div class="form-group">
                <label for="edit_full_name">Full Name <span class="req">*</span></label>
                <input type="text" id="edit_full_name" name="full_name" required
                       value="<?= htmlspecialchars($editRecord['full_name'], ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div class="form-group">
                <label>Username</label>
                <input type="text" value="<?= htmlspecialchars($editRecord['username'], ENT_QUOTES, 'UTF-8') ?>"
                       disabled class="input-disabled">
                <small class="field-hint">Username cannot be changed.</small>
            </div>
            <div class="form-group">
                <label for="edit_role">Role <span class="req">*</span></label>
                <select id="edit_role" name="role"
                    <?= ($editRecord['id'] === (int)$_SESSION['user_id']) ? 'disabled title="You cannot change your own role."' : '' ?>>
                    <?php foreach ($allRoles as $r): ?>
                        <option value="<?= $r ?>" <?= $editRecord['role'] === $r ? 'selected' : '' ?>>
                            <?= $r ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if ($editRecord['id'] === (int)$_SESSION['user_id']): ?>
                    <input type="hidden" name="role" value="<?= htmlspecialchars($editRecord['role'], ENT_QUOTES, 'UTF-8') ?>">
                    <small class="field-hint">You cannot change your own role.</small>
                <?php endif; ?>
            </div>
            <div class="form-group">
                <label for="edit_email">Email Address</label>
                <input type="email" id="edit_email" name="email"
                       value="<?= htmlspecialchars($editRecord['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                       placeholder="user@tibebe-ghion.edu.et">
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save"></i> Save Changes
            </button>
            <a href="users.php" class="btn btn-secondary">
                <i class="fas fa-times"></i> Cancel
            </a>
        </div>
    </form>

    <hr style="margin:1.5rem 0;border:none;border-top:1px solid var(--border)">

    <!-- Reset Password -->
    <div class="reset-pwd-section">
        <h3 style="font-size:.95rem;font-weight:600;margin-bottom:.85rem;display:flex;align-items:center;gap:.4rem">
            <i class="fas fa-key" style="color:var(--warning)"></i> Reset Password
        </h3>
        <form method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="reset_password">
            <input type="hidden" name="id" value="<?= $editRecord['id'] ?>">
            <div class="form-grid" style="grid-template-columns:repeat(auto-fit,minmax(220px,1fr))">
                <div class="form-group">
                    <label for="new_pwd">New Password <span class="req">*</span></label>
                    <div class="input-eye-wrap">
                        <input type="password" id="new_pwd" name="new_password" required
                               placeholder="Min. 6 characters" autocomplete="new-password">
                        <button type="button" class="eye-btn" onclick="togglePwd('new_pwd',this)" tabindex="-1">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
                <div class="form-group">
                    <label for="confirm_pwd">Confirm Password <span class="req">*</span></label>
                    <div class="input-eye-wrap">
                        <input type="password" id="confirm_pwd" name="confirm_password" required
                               placeholder="Re-enter password" autocomplete="new-password">
                        <button type="button" class="eye-btn" onclick="togglePwd('confirm_pwd',this)" tabindex="-1">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
            </div>
            <div class="form-actions" style="margin-top:.85rem">
                <button type="submit" class="btn btn-warning">
                    <i class="fas fa-key"></i> Reset Password
                </button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- ── Users Table ────────────────────────────────────────── -->
<div class="card">
    <div class="card-header">
        <h2><i class="fas fa-users"></i> All Users</h2>
        <span style="color:var(--muted);font-size:.85rem"><?= count($users) ?> user(s)</span>
    </div>

    <div class="filter-bar">
        <input type="text" id="tableSearch" placeholder="&#xf002;  Search by name, username, email…" style="flex:1;min-width:200px">
        <select id="roleFilter">
            <option value="">All Roles</option>
            <?php foreach ($roles as $r): ?>
                <option value="<?= strtolower($r) ?>"><?= $r ?></option>
            <?php endforeach; ?>
            <option value="patient">Patient</option>
        </select>
    </div>

    <?php if (empty($users)): ?>
        <div class="empty-state">
            <i class="fas fa-users"></i>
            <p>No users found. Create the first user above.</p>
        </div>
    <?php else: ?>
    <div class="table-responsive">
        <table id="usersTable">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Full Name</th>
                    <th>Username</th>
                    <th>Role</th>
                    <th>Email</th>
                    <th>Joined</th>
                    <th style="text-align:center">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($users as $i => $u): ?>
                <tr data-role="<?= strtolower($u['role']) ?>">
                    <td style="color:var(--muted);font-size:.8rem"><?= $i + 1 ?></td>
                    <td>
                        <div style="display:flex;align-items:center;gap:.6rem">
                            <div class="user-avatar" data-role="<?= strtolower($u['role']) ?>">
                                <?= strtoupper(substr($u['full_name'], 0, 1)) ?>
                            </div>
                            <div>
                                <strong><?= htmlspecialchars($u['full_name'], ENT_QUOTES, 'UTF-8') ?></strong>
                                <?php if ($u['id'] === (int)$_SESSION['user_id']): ?>
                                    <span class="badge badge-secondary" style="font-size:.65rem;margin-left:.3rem">You</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </td>
                    <td>
                        <code style="background:#f1f5f9;padding:.15rem .45rem;border-radius:4px;font-size:.82rem">
                            <?= htmlspecialchars($u['username'], ENT_QUOTES, 'UTF-8') ?>
                        </code>
                    </td>
                    <td><?= roleBadge($u['role']) ?></td>
                    <td>
                        <?php if (!empty($u['email'])): ?>
                            <a href="mailto:<?= htmlspecialchars($u['email'], ENT_QUOTES, 'UTF-8') ?>"
                               style="font-size:.85rem">
                                <?= htmlspecialchars($u['email'], ENT_QUOTES, 'UTF-8') ?>
                            </a>
                        <?php else: ?>
                            <span style="color:var(--muted);font-size:.82rem">—</span>
                        <?php endif; ?>
                    </td>
                    <td style="font-size:.82rem;color:var(--muted)">
                        <?= date('M j, Y', strtotime($u['created_at'])) ?>
                    </td>
                    <td style="text-align:center;white-space:nowrap">
                        <a href="users.php?edit=<?= $u['id'] ?>#editSection"
                           class="btn btn-sm btn-warning btn-icon" title="Edit user">
                            <i class="fas fa-edit"></i>
                        </a>
                        <?php if ($u['id'] !== (int)$_SESSION['user_id']): ?>
                        <form method="POST" style="display:inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= $u['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-danger btn-icon"
                                    data-confirm="Delete user '<?= htmlspecialchars($u['username'], ENT_QUOTES, 'UTF-8') ?>'? This action cannot be undone."
                                    title="Delete user">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                        <?php else: ?>
                            <span class="btn btn-sm btn-secondary btn-icon" style="opacity:.4;cursor:not-allowed" title="Cannot delete yourself">
                                <i class="fas fa-trash"></i>
                            </span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<!-- ── Inline Styles ──────────────────────────────────────── -->
<style>
.req { color: var(--danger); }

/* Avatar circle */
.user-avatar {
    width: 34px; height: 34px; border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    font-weight: 700; font-size: .85rem; flex-shrink: 0;
    background: #e2e8f0; color: var(--text);
}
.user-avatar[data-role="admin"]      { background: #fee2e2; color: #b91c1c; }
.user-avatar[data-role="researcher"] { background: #e0f2fe; color: #0369a1; }
.user-avatar[data-role="technician"] { background: #dcfce7; color: #15803d; }
.user-avatar[data-role="doctor"]     { background: #ede9fe; color: #6d28d9; }
.user-avatar[data-role="patient"]    { background: #fef9c3; color: #92400e; }

/* Password eye toggle */
.input-eye-wrap { position: relative; display: flex; }
.input-eye-wrap input { flex: 1; padding-right: 2.5rem; }
.eye-btn {
    position: absolute; right: .5rem; top: 50%; transform: translateY(-50%);
    background: none; border: none; cursor: pointer; color: var(--muted);
    padding: .2rem; font-size: .9rem; line-height: 1;
}
.eye-btn:hover { color: var(--primary); }

/* Disabled input */
.input-disabled { background: #f8fafc !important; color: var(--muted) !important; cursor: not-allowed; }

/* Field hint */
.field-hint { font-size: .78rem; color: var(--muted); margin-top: .15rem; }

/* Reset password section */
.reset-pwd-section { background: #fffbeb; border: 1px solid #fde68a; border-radius: var(--radius); padding: 1rem 1.25rem; }
</style>

<!-- ── Page Scripts ───────────────────────────────────────── -->
<script>
/* Toggle add form */
function toggleForm(id) {
    const el = document.getElementById(id);
    const isHidden = el.style.display === 'none' || el.style.display === '';
    el.style.display = isHidden ? 'block' : 'none';
    if (isHidden) el.querySelector('input:not([type=hidden])').focus();
}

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

/* Role filter */
const roleFilter = document.getElementById('roleFilter');
if (roleFilter) {
    roleFilter.addEventListener('change', applyFilters);
}

/* Combined search + role filter */
const searchInput = document.getElementById('tableSearch');
if (searchInput) {
    searchInput.addEventListener('input', applyFilters);
}

function applyFilters() {
    const q    = (searchInput ? searchInput.value.toLowerCase() : '');
    const role = (roleFilter  ? roleFilter.value.toLowerCase()  : '');
    document.querySelectorAll('#usersTable tbody tr').forEach(row => {
        const text     = row.textContent.toLowerCase();
        const rowRole  = row.dataset.role || '';
        const matchQ   = !q    || text.includes(q);
        const matchR   = !role || rowRole === role;
        row.style.display = (matchQ && matchR) ? '' : 'none';
    });
}

/* Auto-open add form if there was a validation error on create */
<?php if ($msgType === 'danger' && ($_POST['action'] ?? '') === 'create'): ?>
document.addEventListener('DOMContentLoaded', () => {
    const f = document.getElementById('addForm');
    if (f) f.style.display = 'block';
});
<?php endif; ?>
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
