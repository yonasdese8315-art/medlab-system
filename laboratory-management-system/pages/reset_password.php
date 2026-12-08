<?php
/**
 * Self-Service Password Reset
 * Verifies identity using: Username + Full Name
 * Works for ALL users — no email required
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../models/User.php';

// Already logged in — go to dashboard
if (!empty($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '/pages/dashboard.php');
    exit;
}

$db        = getDB();
$userModel = new User();
$step      = 'request';
$token     = trim($_GET['token'] ?? '');
$message   = '';
$msgType   = 'success';
$tokenUser = null;

// ── Ensure reset tokens table exists ──────────────────────────────────────
try {
    $db->exec("
        CREATE TABLE IF NOT EXISTS password_reset_tokens (
            id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id    INT UNSIGNED NOT NULL,
            token      VARCHAR(64)  NOT NULL UNIQUE,
            expires_at DATETIME     NOT NULL,
            used       TINYINT(1)   NOT NULL DEFAULT 0,
            created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_prt_user FOREIGN KEY (user_id)
                REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
} catch (Throwable $e) { /* table already exists */ }

// ── Validate token from URL ────────────────────────────────────────────────
if ($token !== '') {
    $stmt = $db->prepare(
        "SELECT t.*, u.username, u.full_name, u.email
         FROM password_reset_tokens t
         JOIN users u ON u.id = t.user_id
         WHERE t.token = :tok AND t.used = 0 AND t.expires_at > NOW()
         LIMIT 1"
    );
    $stmt->execute([':tok' => $token]);
    $tokenUser = $stmt->fetch();
    $step = $tokenUser ? 'reset' : 'expired';
}

// ── POST ───────────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    /* ── STEP 1: Verify identity ── */
    if ($action === 'request_reset') {
        $username  = trim($_POST['username']  ?? '');
        $full_name = trim($_POST['full_name'] ?? '');

        if (!$username || !$full_name) {
            $message = 'Both username and full name are required.';
            $msgType = 'danger';
        } else {
            // Match username AND full name (case-insensitive full name)
            $stmt = $db->prepare(
                "SELECT * FROM users
                 WHERE username = :u
                   AND LOWER(full_name) = LOWER(:fn)
                 LIMIT 1"
            );
            $stmt->execute([':u' => $username, ':fn' => $full_name]);
            $user = $stmt->fetch();

            if (!$user) {
                $message = 'No account found with that username and full name. Please check your details.';
                $msgType = 'danger';
            } else {
                // Delete old tokens for this user
                $db->prepare("DELETE FROM password_reset_tokens WHERE user_id = :uid")
                   ->execute([':uid' => $user['id']]);

                // Create new token — valid 30 minutes
                $newToken = bin2hex(random_bytes(32));
                $expires  = date('Y-m-d H:i:s', strtotime('+30 minutes'));
                $db->prepare(
                    "INSERT INTO password_reset_tokens (user_id, token, expires_at)
                     VALUES (:uid, :tok, :exp)"
                )->execute([':uid' => $user['id'], ':tok' => $newToken, ':exp' => $expires]);

                header('Location: ' . BASE_URL . '/pages/reset_password.php?token=' . $newToken);
                exit;
            }
        }

    /* ── STEP 2: Save new password ── */
    } elseif ($action === 'do_reset') {
        $tok = $_POST['token']    ?? '';
        $pw  = $_POST['password'] ?? '';
        $cf  = $_POST['confirm']  ?? '';

        $stmt = $db->prepare(
            "SELECT * FROM password_reset_tokens
             WHERE token = :tok AND used = 0 AND expires_at > NOW() LIMIT 1"
        );
        $stmt->execute([':tok' => $tok]);
        $tr = $stmt->fetch();

        if (!$tr) {
            $step = 'expired';
        } elseif (strlen($pw) < 6) {
            $message = 'Password must be at least 6 characters.';
            $msgType = 'danger';
            $step    = 'reset';
            $token   = $tok;
            $s2 = $db->prepare("SELECT username, full_name, email FROM users WHERE id = :id LIMIT 1");
            $s2->execute([':id' => $tr['user_id']]);
            $tokenUser = array_merge($tr, $s2->fetch() ?: []);
        } elseif ($pw !== $cf) {
            $message = 'Passwords do not match.';
            $msgType = 'danger';
            $step    = 'reset';
            $token   = $tok;
            $s2 = $db->prepare("SELECT username, full_name, email FROM users WHERE id = :id LIMIT 1");
            $s2->execute([':id' => $tr['user_id']]);
            $tokenUser = array_merge($tr, $s2->fetch() ?: []);
        } else {
            $userModel->updatePassword((int)$tr['user_id'], password_hash($pw, PASSWORD_BCRYPT));
            $db->prepare("UPDATE password_reset_tokens SET used = 1 WHERE token = :tok")
               ->execute([':tok' => $tok]);
            $step = 'done';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Reset Password — MedLab</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{
  --bg:#0d1b2e;--bg3:#112240;
  --accent:#00d4ff;--accent2:#0099cc;
  --green:#00e676;--red:#ff4757;
  --text:#e8f4fd;--muted:#7a9bb5;--border:#1e3a5f;
}
body{font-family:'Inter',sans-serif;background:var(--bg);color:var(--text);
     min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px}
.box{background:var(--bg3);border:1px solid var(--border);border-radius:16px;
     width:100%;max-width:440px;padding:36px 32px;box-shadow:0 24px 64px rgba(0,0,0,.6)}
.brand{display:flex;align-items:center;gap:10px;font-weight:700;font-size:1rem;margin-bottom:28px}
.logo{width:36px;height:36px;background:linear-gradient(135deg,var(--accent),var(--accent2));
      border-radius:9px;display:flex;align-items:center;justify-content:center;
      font-size:.95rem;color:#0d1b2e;flex-shrink:0}
h2{font-size:1.2rem;font-weight:700;margin-bottom:8px}
.sub{font-size:.85rem;color:var(--muted);margin-bottom:24px;line-height:1.6}
.form-group{margin-bottom:16px}
.form-group label{display:block;font-size:.83rem;font-weight:600;color:var(--muted);margin-bottom:6px}
.iw{position:relative}
.iw i.ico{position:absolute;left:12px;top:50%;transform:translateY(-50%);
           color:var(--muted);font-size:.82rem;pointer-events:none}
.iw input{width:100%;padding:11px 14px 11px 36px;background:var(--bg);
          border:1px solid var(--border);border-radius:8px;color:var(--text);
          font-size:.9rem;font-family:inherit;transition:border-color .2s}
.iw input:focus{outline:none;border-color:var(--accent)}
.iw input::placeholder{color:var(--muted)}
.eye{position:absolute;right:12px;top:50%;transform:translateY(-50%);
     background:none;border:none;color:var(--muted);cursor:pointer;font-size:.85rem;padding:2px}
.eye:hover{color:var(--accent)}
.pw-bar{height:4px;border-radius:2px;background:var(--border);margin-top:6px;overflow:hidden}
.pw-fill{height:100%;border-radius:2px;transition:width .3s,background .3s;width:0}
.hint{font-size:.73rem;color:var(--muted);margin-top:3px}
.match-ok{color:var(--green)}.match-err{color:var(--red)}
.btn{display:flex;align-items:center;justify-content:center;gap:8px;width:100%;
     padding:12px;border-radius:8px;font-weight:600;font-size:.95rem;cursor:pointer;
     border:none;transition:all .25s;margin-top:4px;text-decoration:none}
.btn-primary{background:linear-gradient(135deg,var(--accent),var(--accent2));color:#0d1b2e}
.btn-primary:hover{transform:translateY(-1px);box-shadow:0 6px 20px rgba(0,212,255,.3)}
.alert{padding:12px 14px;border-radius:8px;font-size:.85rem;margin-bottom:16px;
       display:flex;align-items:flex-start;gap:8px;line-height:1.5}
.alert-danger {background:rgba(255,71,87,.1);border:1px solid rgba(255,71,87,.3);color:#ff6b7a}
.alert-success{background:rgba(0,230,118,.1);border:1px solid rgba(0,230,118,.3);color:var(--green)}
.back{display:inline-flex;align-items:center;gap:6px;color:var(--muted);font-size:.83rem;
      text-decoration:none;margin-bottom:20px;transition:color .2s}
.back:hover{color:var(--accent)}
.step-icon{width:64px;height:64px;border-radius:50%;display:flex;align-items:center;
           justify-content:center;margin:0 auto 20px;font-size:1.8rem}
.step-icon.green{background:rgba(0,230,118,.15);color:var(--green)}
.step-icon.red  {background:rgba(255,71,87,.15);color:var(--red)}
.chip{background:rgba(0,212,255,.08);border:1px solid rgba(0,212,255,.2);
      border-radius:8px;padding:10px 14px;margin-bottom:20px;font-size:.85rem}
.chip strong{color:var(--accent)}
.divider{display:flex;align-items:center;gap:10px;margin:16px 0;color:var(--muted);font-size:.78rem}
.divider::before,.divider::after{content:'';flex:1;height:1px;background:var(--border)}
.info-box{background:rgba(0,212,255,.07);border:1px solid rgba(0,212,255,.2);
          border-radius:8px;padding:12px 14px;font-size:.82rem;color:var(--muted);
          margin-bottom:20px;line-height:1.6}
.info-box i{color:var(--accent);margin-right:5px}
</style>
</head>
<body>
<div class="box">

    <div class="brand">
        <div class="logo"><i class="fas fa-flask"></i></div>
        MedLab — Tibebe Ghion Hospital
    </div>

    <?php if ($step === 'request'): ?>
    <!-- ══════ STEP 1: Verify identity ══════ -->
    <a href="<?= BASE_URL ?>/index.php" class="back">
        <i class="fas fa-arrow-left"></i> Back to Sign In
    </a>
    <h2>Reset Your Password</h2>
    <p class="sub">Enter your <strong style="color:var(--text)">username</strong> and your <strong style="color:var(--text)">full name</strong> exactly as registered. No email needed.</p>

    <div class="info-box">
        <i class="fas fa-info-circle"></i>
        Your full name must match exactly what you used when you registered (e.g. <em>John Doe</em>).
    </div>

    <?php if ($message): ?>
    <div class="alert alert-<?= $msgType ?>">
        <i class="fas fa-exclamation-circle"></i>
        <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
    </div>
    <?php endif; ?>

    <form method="POST" novalidate>
        <input type="hidden" name="action" value="request_reset">

        <div class="form-group">
            <label>Username <span style="color:var(--red)">*</span></label>
            <div class="iw">
                <i class="fas fa-user ico"></i>
                <input type="text" name="username" placeholder="Your login username"
                       required autocomplete="username"
                       value="<?= htmlspecialchars($_POST['username'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
            </div>
        </div>

        <div class="form-group">
            <label>Full Name <span style="color:var(--red)">*</span></label>
            <div class="iw">
                <i class="fas fa-id-card ico"></i>
                <input type="text" name="full_name" placeholder="Your full name as registered"
                       required autocomplete="name"
                       value="<?= htmlspecialchars($_POST['full_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
            </div>
        </div>

        <button type="submit" class="btn btn-primary">
            <i class="fas fa-shield-alt"></i> Verify Identity
        </button>
    </form>

    <div class="divider">or</div>
    <p style="text-align:center;font-size:.82rem;color:var(--muted)">
        Remember your password?
        <a href="<?= BASE_URL ?>/index.php" style="color:var(--accent);font-weight:600">Sign In</a>
    </p>

    <?php elseif ($step === 'reset' && $tokenUser): ?>
    <!-- ══════ STEP 2: Set new password ══════ -->
    <h2>Set New Password</h2>
    <p class="sub">Identity confirmed. Choose a new password for your account.</p>

    <div class="chip">
        <i class="fas fa-user-check" style="color:var(--green);margin-right:6px"></i>
        Account: <strong><?= htmlspecialchars($tokenUser['full_name'], ENT_QUOTES, 'UTF-8') ?></strong>
        &nbsp;·&nbsp;
        <span style="color:var(--muted)">@<?= htmlspecialchars($tokenUser['username'], ENT_QUOTES, 'UTF-8') ?></span>
    </div>

    <?php if ($message): ?>
    <div class="alert alert-<?= $msgType ?>">
        <i class="fas fa-exclamation-circle"></i>
        <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
    </div>
    <?php endif; ?>

    <form method="POST" novalidate>
        <input type="hidden" name="action" value="do_reset">
        <input type="hidden" name="token"
               value="<?= htmlspecialchars($tokenUser['token'] ?? $token, ENT_QUOTES, 'UTF-8') ?>">

        <div class="form-group">
            <label>New Password <span style="color:var(--red)">*</span></label>
            <div class="iw">
                <i class="fas fa-lock ico"></i>
                <input type="password" id="pw" name="password"
                       placeholder="Min. 6 characters" required
                       autocomplete="new-password" oninput="checkStr(this)">
                <button type="button" class="eye" onclick="togglePw('pw',this)">
                    <i class="fas fa-eye"></i>
                </button>
            </div>
            <div class="pw-bar"><div class="pw-fill" id="pwFill"></div></div>
            <div class="hint" id="pwHint"></div>
        </div>

        <div class="form-group">
            <label>Confirm New Password <span style="color:var(--red)">*</span></label>
            <div class="iw">
                <i class="fas fa-lock ico"></i>
                <input type="password" id="cf" name="confirm"
                       placeholder="Repeat new password" required
                       autocomplete="new-password" oninput="checkMatch()">
                <button type="button" class="eye" onclick="togglePw('cf',this)">
                    <i class="fas fa-eye"></i>
                </button>
            </div>
            <div class="hint" id="matchHint"></div>
        </div>

        <button type="submit" class="btn btn-primary">
            <i class="fas fa-save"></i> Save New Password
        </button>
    </form>

    <?php elseif ($step === 'done'): ?>
    <!-- ══════ STEP 3: Success ══════ -->
    <div style="text-align:center;padding:8px 0">
        <div class="step-icon green"><i class="fas fa-check-circle"></i></div>
        <h2 style="margin-bottom:10px">Password Reset!</h2>
        <p class="sub" style="margin:0 auto 24px">
            Your password has been changed successfully.<br>
            You can now sign in with your new password.
        </p>
        <a href="<?= BASE_URL ?>/index.php" class="btn btn-primary">
            <i class="fas fa-sign-in-alt"></i> Sign In Now
        </a>
    </div>

    <?php elseif ($step === 'expired'): ?>
    <!-- ══════ Expired token ══════ -->
    <div style="text-align:center;padding:8px 0">
        <div class="step-icon red"><i class="fas fa-clock"></i></div>
        <h2 style="margin-bottom:10px">Link Expired</h2>
        <p class="sub" style="margin:0 auto 24px">
            This reset session has expired or already been used.<br>
            Reset sessions are valid for <strong style="color:var(--text)">30 minutes</strong>.
        </p>
        <a href="<?= BASE_URL ?>/pages/reset_password.php" class="btn btn-primary">
            <i class="fas fa-redo"></i> Try Again
        </a>
    </div>

    <?php endif; ?>

</div>

<script>
function togglePw(id, btn) {
    const inp = document.getElementById(id);
    const ico = btn.querySelector('i');
    inp.type  = inp.type === 'password' ? 'text' : 'password';
    ico.className = inp.type === 'password' ? 'fas fa-eye' : 'fas fa-eye-slash';
}
function checkStr(inp) {
    const v    = inp.value;
    const fill = document.getElementById('pwFill');
    const hint = document.getElementById('pwHint');
    let s = 0;
    if (v.length >= 6)        s++;
    if (v.length >= 10)       s++;
    if (/[A-Z]/.test(v))      s++;
    if (/[0-9]/.test(v))      s++;
    if (/[^A-Za-z0-9]/.test(v)) s++;
    const c = ['#ff4757','#ff6b35','#ffd32a','#7bed9f','#00e676'];
    const l = ['Very Weak','Weak','Fair','Good','Strong'];
    fill.style.width      = (s / 5 * 100) + '%';
    fill.style.background = c[s - 1] || '#ff4757';
    hint.textContent      = v.length ? (l[s - 1] || 'Very Weak') : '';
    hint.style.color      = c[s - 1] || '#ff4757';
    checkMatch();
}
function checkMatch() {
    const pw   = document.getElementById('pw')?.value || '';
    const cf   = document.getElementById('cf')?.value || '';
    const hint = document.getElementById('matchHint');
    if (!hint || !cf) { if (hint) hint.textContent = ''; return; }
    hint.textContent = pw === cf ? '✓ Passwords match' : '✗ Passwords do not match';
    hint.className   = 'hint ' + (pw === cf ? 'match-ok' : 'match-err');
}
</script>
</body>
</html>
