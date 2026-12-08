
<?php
require_once __DIR__ . '/../includes/auth_check.php';
$auth = new AuthController();
$auth->requireRole('Patient');

require_once __DIR__ . '/../models/Patient.php';
require_once __DIR__ . '/../models/User.php';
$patientModel = new Patient();
$userModel    = new User();

$userId  = (int)$_SESSION['user_id'];
$patient = $patientModel->getByUserId($userId);
if (!$patient) { $patientModel->createOrUpdate($userId, []); $patient = $patientModel->getByUserId($userId); }
if (!$patient) { die('<p style="font-family:sans-serif;padding:2rem;color:red">Error: Could not load patient profile. Please contact the administrator.</p>'); }

$message = ''; $msgType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {
        $fn = trim($_POST['full_name'] ?? '');
        $em = trim($_POST['email']     ?? '');
        if (!$fn) { $message = 'Full name is required.'; $msgType = 'danger'; }
        elseif ($em && !filter_var($em, FILTER_VALIDATE_EMAIL)) { $message = 'Invalid email.'; $msgType = 'danger'; }
        else {
            $userModel->update($userId, ['full_name'=>$fn,'role'=>'Patient','email'=>$em?:null]);
            $patientModel->createOrUpdate($userId, $_POST);
            $_SESSION['user_name'] = $fn;
            $message = 'Profile updated successfully.';
            $patient = $patientModel->getByUserId($userId);
        }

    } elseif ($action === 'change_password') {
        $cur = $_POST['current_password'] ?? '';
        $new = $_POST['new_password']     ?? '';
        $cf  = $_POST['confirm_password'] ?? '';
        $row = $userModel->findByUsernameOrEmail($patient['username']);
        $hash = $row['password_hash'] ?? '';
        $ok = password_verify($cur, $hash) || (!str_starts_with($hash,'$2') && $hash===$cur);
        if (!$ok)           { $message='Current password is incorrect.'; $msgType='danger'; }
        elseif (strlen($new)<6) { $message='Password must be at least 6 characters.'; $msgType='danger'; }
        elseif ($new!==$cf) { $message='Passwords do not match.'; $msgType='danger'; }
        else { $userModel->updatePassword($userId, password_hash($new, PASSWORD_BCRYPT)); $message='Password changed successfully.'; }
    }
}

$pageTitle = 'My Profile';
?>
<?php require_once __DIR__ . '/../includes/header.php'; ?>

<div class="page-header">
    <h1><i class="fas fa-user-circle"></i> My Profile</h1>
    <a href="<?= BASE_URL ?>/pages/patient_dashboard.php" class="btn btn-secondary">
        <i class="fas fa-arrow-left"></i> Dashboard
    </a>
</div>

<?php if ($message): ?>
<div class="alert alert-<?= $msgType ?>" data-auto-dismiss>
    <i class="fas fa-<?= $msgType==='success'?'check-circle':'exclamation-circle' ?>"></i>
    <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
</div>
<?php endif; ?>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:1.25rem;align-items:start">

    <!-- Personal Info -->
    <div class="card">
        <div class="card-header"><h2><i class="fas fa-id-card"></i> Personal Information</h2></div>
        <form method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="update_profile">
            <div class="form-grid">
                <div class="form-group form-full">
                    <label>Full Name <span class="req">*</span></label>
                    <input type="text" name="full_name" required value="<?= htmlspecialchars($patient['full_name'], ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div class="form-group form-full">
                    <label>Email</label>
                    <input type="email" name="email" value="<?= htmlspecialchars($patient['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="your@email.com">
                </div>
                <div class="form-group">
                    <label>Date of Birth</label>
                    <input type="date" name="date_of_birth" value="<?= htmlspecialchars($patient['date_of_birth'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div class="form-group">
                    <label>Gender</label>
                    <select name="gender">
                        <option value="">— Select —</option>
                        <?php foreach (['Male','Female'] as $g): ?>
                        <option value="<?= $g ?>" <?= ($patient['gender']??'')===$g?'selected':'' ?>><?= $g ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Blood Group</label>
                    <select name="blood_group">
                        <option value="">— Select —</option>
                        <?php foreach (['A+','A-','B+','B-','AB+','AB-','O+','O-'] as $bg): ?>
                        <option value="<?= $bg ?>" <?= ($patient['blood_group']??'')===$bg?'selected':'' ?>><?= $bg ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Phone Number</label>
                    <input type="tel" name="phone" value="<?= htmlspecialchars($patient['phone'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="+251 9XX XXX XXX">
                </div>
                <div class="form-group form-full">
                    <label>Address</label>
                    <textarea name="address" style="min-height:60px"><?= htmlspecialchars($patient['address'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                </div>
                <div class="form-group">
                    <label>Emergency Contact Name</label>
                    <input type="text" name="emergency_contact" value="<?= htmlspecialchars($patient['emergency_contact'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="Contact person name">
                </div>
                <div class="form-group">
                    <label>Emergency Contact Phone</label>
                    <input type="tel" name="emergency_phone" value="<?= htmlspecialchars($patient['emergency_phone'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="+251 9XX XXX XXX">
                </div>
                <div class="form-group form-full">
                    <label>Medical Notes <small style="color:var(--muted)">(allergies, chronic conditions, current medications)</small></label>
                    <textarea name="medical_notes" style="min-height:80px" placeholder="e.g. Allergic to penicillin, Diabetic, Taking metformin..."><?= htmlspecialchars($patient['medical_notes'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Profile</button>
            </div>
        </form>
    </div>

    <!-- Change Password -->
    <div class="card">
        <div class="card-header"><h2><i class="fas fa-lock"></i> Change Password</h2></div>
        <form method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="change_password">
            <div class="form-group" style="margin-bottom:.85rem">
                <label>Current Password <span class="req">*</span></label>
                <input type="password" name="current_password" required placeholder="Current password" autocomplete="current-password">
            </div>
            <div class="form-group" style="margin-bottom:.85rem">
                <label>New Password <span class="req">*</span></label>
                <input type="password" name="new_password" required placeholder="Min. 6 characters" autocomplete="new-password" minlength="6">
            </div>
            <div class="form-group" style="margin-bottom:.85rem">
                <label>Confirm New Password <span class="req">*</span></label>
                <input type="password" name="confirm_password" required placeholder="Repeat new password" autocomplete="new-password" minlength="6">
            </div>
            <button type="submit" class="btn btn-warning"><i class="fas fa-key"></i> Change Password</button>
        </form>

        <!-- Account Info -->
        <div style="margin-top:1.5rem;padding-top:1rem;border-top:1px solid var(--border)">
            <h3 style="font-size:.9rem;font-weight:600;margin-bottom:.75rem;color:var(--muted)">Account Information</h3>
            <div style="display:flex;flex-direction:column;gap:.5rem;font-size:.85rem">
                <div style="display:flex;justify-content:space-between">
                    <span style="color:var(--muted)">Username</span>
                    <code style="background:#f1f5f9;padding:.1rem .4rem;border-radius:4px"><?= htmlspecialchars($patient['username'], ENT_QUOTES, 'UTF-8') ?></code>
                </div>
                <div style="display:flex;justify-content:space-between">
                    <span style="color:var(--muted)">Role</span>
                    <span class="badge badge-info">Patient</span>
                </div>
                <div style="display:flex;justify-content:space-between">
                    <span style="color:var(--muted)">Member Since</span>
                    <span><?= !empty($patient['registered_at']) ? date('M j, Y', strtotime($patient['registered_at'])) : '—' ?></span>
                </div>
            </div>
        </div>
    </div>

</div>

<style>.req{color:var(--danger)}</style>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
