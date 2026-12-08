<?php
require_once __DIR__ . "/config/database.php";
require_once __DIR__ . "/includes/auth_check.php";
require_once __DIR__ . "/models/User.php";
require_once __DIR__ . "/models/Patient.php";

$auth = new AuthController();

// ── Logout ────────────────────────────────────────────────────────────────
if (isset($_GET["logout"])) {
    $auth->logout();
    header("Location: " . BASE_URL . "/index.php");
    exit;
}

// ── State variables ───────────────────────────────────────────────────────
$error         = "";
$registerError = "";
$activeTab     = "login";

// Preserve form values on error so user doesn't retype everything
$old = ['full_name' => '', 'username' => '', 'email' => '', 'gender' => ''];

// ── POST handling ─────────────────────────────────────────────────────────
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    csrf_verify();
    $action = $_POST["action"] ?? "";

    // ── LOGIN ─────────────────────────────────────────────────────────────
    if ($action === "login") {
        $result = $auth->login(
            trim($_POST["username"] ?? ""),
            $_POST["password"] ?? ""
        );
        if ($result["success"]) {
            $auth->redirectToDashboard(); // exits
        }
        $error     = $result["error"];
        $activeTab = "login";

    // ── REGISTER ─────────────────────────────────────────────────────────
    } elseif ($action === "register") {
        $activeTab = "register";

        $fn     = trim($_POST["full_name"] ?? "");
        $un     = trim($_POST["username"]  ?? "");
        $em     = trim($_POST["email"]     ?? "");
        $pw     = $_POST["password"]       ?? "";
        $cf     = $_POST["confirm"]        ?? "";
        $gender = in_array($_POST["gender"] ?? "", ["Male", "Female"])
                  ? $_POST["gender"] : null;

        // Preserve values for re-display on error
        $old = ['full_name' => $fn, 'username' => $un, 'email' => $em, 'gender' => $gender ?? ''];

        // ── Client-side validation (server-side mirror) ───────────────────
        if (!$fn || !$un || !$pw) {
            $registerError = "Full name, username and password are required.";
        } elseif (!preg_match('/^[a-zA-Z0-9_]{3,60}$/', $un)) {
            $registerError = "Username must be 3–60 characters: letters, numbers, underscores only.";
        } elseif ($em !== "" && !filter_var($em, FILTER_VALIDATE_EMAIL)) {
            $registerError = "Please enter a valid email address.";
        } elseif (strlen($pw) < 6) {
            $registerError = "Password must be at least 6 characters.";
        } elseif ($pw !== $cf) {
            $registerError = "Passwords do not match.";
        } else {
            // ── Database work ─────────────────────────────────────────────
            $db = getDB();
            try {
                // 1. Check username availability BEFORE starting a transaction
                $chk = $db->prepare("SELECT id FROM users WHERE username = :u LIMIT 1");
                $chk->execute([':u' => $un]);
                if ($chk->fetch()) {
                    $registerError = "That username is already taken. Please choose another.";
                } else {
                    // 2. Atomic insert: users + patients together
                    $db->beginTransaction();

                    $userModel = new User();
                    $newId = $userModel->create([
                        "full_name"     => $fn,
                        "username"      => $un,
                        "password_hash" => password_hash($pw, PASSWORD_BCRYPT),
                        "role"          => "Patient",
                        "email"         => $em !== "" ? $em : null,
                    ]);

                    if (!$newId) {
                        throw new RuntimeException("User insert returned no ID.");
                    }

                    $pm = new Patient();
                    $pm->createOrUpdate($newId, ['gender' => $gender]);

                    $db->commit();

                    // Set session and redirect immediately — no JS needed
                    $_SESSION['user_id']   = $newId;
                    $_SESSION['user_name'] = $fn;
                    $_SESSION['user_role'] = 'Patient';

                    header("Location: " . BASE_URL . "/pages/patient_dashboard.php");
                    exit;
                }

            } catch (PDOException $e) {
                try { if ($db->inTransaction()) $db->rollBack(); } catch (Throwable $_) {}
                error_log("Registration PDOException [" . $e->getCode() . "]: " . $e->getMessage());

                // Duplicate username race condition (caught after explicit check)
                if ($e->getCode() === '23000' || str_contains($e->getMessage(), 'Duplicate entry')) {
                    $registerError = "That username is already taken. Please choose another.";
                } else {
                    $registerError = "Registration failed. Please try again.";
                }

            } catch (Throwable $e) {
                try { if (isset($db) && $db->inTransaction()) $db->rollBack(); } catch (Throwable $_) {}
                error_log("Registration error: " . $e->getMessage());
                $registerError = "An unexpected error occurred. Please try again.";
            }
        }
    }

    // ── GET: redirect if already logged in ───────────────────────────────────
} else {
    if ($auth->isLoggedIn()) {
        $auth->redirectToDashboard(); // exits
    }
}

// ── Template variables ────────────────────────────────────────────────────
$csrf      = csrf_token();
$openModal = ($_SERVER["REQUEST_METHOD"] === "POST") ? "true" : "false";
$openTab   = $activeTab;
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Tibebe Ghion Medical Laboratory Management System</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{
  --bg:#0d1b2e;--bg2:#0f2035;--bg3:#112240;--card:#0a1628;
  --accent:#00d4ff;--accent2:#0099cc;--green:#00e676;--red:#ff4757;--yellow:#ffd32a;
  --text:#e8f4fd;--muted:#7a9bb5;--border:#1e3a5f;
  --nav-h:70px;--radius:12px;--shadow:0 8px 32px rgba(0,0,0,.4);
}
html{scroll-behavior:smooth;font-size:16px}
body{font-family:'Inter',sans-serif;background:var(--bg);color:var(--text);line-height:1.6;overflow-x:hidden}
a{color:inherit;text-decoration:none}
img{max-width:100%;display:block}
.container{max-width:1200px;margin:0 auto;padding:0 24px}
.btn{display:inline-flex;align-items:center;gap:8px;padding:12px 28px;border-radius:8px;font-weight:600;font-size:.95rem;cursor:pointer;border:none;transition:all .25s;white-space:nowrap}
.btn-primary{background:linear-gradient(135deg,var(--accent),var(--accent2));color:#0d1b2e}
.btn-primary:hover{transform:translateY(-2px);box-shadow:0 8px 24px rgba(0,212,255,.35)}
.btn-outline{background:transparent;border:2px solid var(--accent);color:var(--accent)}
.btn-outline:hover{background:var(--accent);color:#0d1b2e;transform:translateY(-2px)}
.btn-sm{padding:8px 18px;font-size:.85rem}
.section-tag{display:inline-block;background:rgba(0,212,255,.12);color:var(--accent);border:1px solid rgba(0,212,255,.3);border-radius:20px;padding:4px 16px;font-size:.8rem;font-weight:600;letter-spacing:.08em;text-transform:uppercase;margin-bottom:14px}
.section-title{font-size:2.2rem;font-weight:800;line-height:1.2;margin-bottom:16px}
.section-title span{color:var(--accent)}
.section-sub{color:var(--muted);font-size:1.05rem;max-width:600px}
</style>

<style>
/* ── NAV ── */
#navbar{position:fixed;top:0;left:0;right:0;height:var(--nav-h);z-index:1000;transition:background .3s,box-shadow .3s;padding:0 24px}
#navbar.scrolled{background:rgba(13,27,46,.97);backdrop-filter:blur(12px);box-shadow:0 2px 20px rgba(0,0,0,.5)}
.nav-inner{max-width:1200px;margin:0 auto;height:100%;display:flex;align-items:center;justify-content:space-between;gap:24px}
.nav-brand{display:flex;align-items:center;gap:12px;font-weight:800;font-size:1.2rem}
.nav-brand .logo-icon{width:40px;height:40px;background:linear-gradient(135deg,var(--accent),var(--accent2));border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:1.1rem;color:#0d1b2e}
.nav-brand .brand-sub{font-size:.7rem;font-weight:400;color:var(--muted);display:block;line-height:1}
.nav-links{display:flex;align-items:center;gap:4px;list-style:none}
.nav-links a{padding:8px 14px;border-radius:6px;font-size:.9rem;font-weight:500;color:var(--muted);transition:all .2s;position:relative}
.nav-links a:hover,.nav-links a.active{color:var(--text)}
.nav-links a.active::after{content:'';position:absolute;bottom:2px;left:50%;transform:translateX(-50%);width:20px;height:2px;background:var(--accent);border-radius:2px}
.nav-actions{display:flex;align-items:center;gap:12px}
.hamburger{display:none;flex-direction:column;gap:5px;cursor:pointer;padding:6px;background:none;border:none}
.hamburger span{display:block;width:24px;height:2px;background:var(--text);border-radius:2px;transition:all .3s}
.hamburger.open span:nth-child(1){transform:translateY(7px) rotate(45deg)}
.hamburger.open span:nth-child(2){opacity:0}
.hamburger.open span:nth-child(3){transform:translateY(-7px) rotate(-45deg)}
.mobile-menu{display:none;position:fixed;top:var(--nav-h);left:0;right:0;background:rgba(13,27,46,.98);backdrop-filter:blur(12px);padding:20px 24px;border-bottom:1px solid var(--border);z-index:999}
.mobile-menu.open{display:block}
.mobile-menu ul{list-style:none;display:flex;flex-direction:column;gap:4px}
.mobile-menu a{display:block;padding:12px 16px;border-radius:8px;font-weight:500;color:var(--muted);transition:all .2s}
.mobile-menu a:hover{background:var(--bg3);color:var(--text)}
.mobile-menu .btn{width:100%;justify-content:center;margin-top:12px}
</style>

<style>
/* ── HERO ── */
#home{min-height:100vh;display:flex;align-items:center;padding-top:var(--nav-h);background:radial-gradient(ellipse 80% 60% at 50% 0%,rgba(0,212,255,.08) 0%,transparent 70%),var(--bg)}
.hero-inner{display:grid;grid-template-columns:1fr 1fr;gap:60px;align-items:center;padding:80px 0}
.hero-badge{display:inline-flex;align-items:center;gap:8px;background:rgba(0,212,255,.1);border:1px solid rgba(0,212,255,.25);border-radius:20px;padding:6px 16px;font-size:.8rem;font-weight:600;color:var(--accent);margin-bottom:24px}
.hero-badge .dot{width:8px;height:8px;background:var(--green);border-radius:50%;animation:pulse 2s infinite}
@keyframes pulse{0%,100%{opacity:1;transform:scale(1)}50%{opacity:.6;transform:scale(1.3)}}
.hero-title{font-size:3.2rem;font-weight:800;line-height:1.15;margin-bottom:20px}
.hero-title span{background:linear-gradient(135deg,var(--accent),#7b61ff);-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text}
.hero-desc{color:var(--muted);font-size:1.1rem;margin-bottom:36px;max-width:520px}
.hero-cta{display:flex;gap:16px;flex-wrap:wrap}
.hero-visual{position:relative}
.hero-card{background:var(--card);border:1px solid var(--border);border-radius:var(--radius);padding:24px;margin-bottom:16px;transition:transform .3s}
.hero-card:hover{transform:translateY(-4px)}
.hero-card-header{display:flex;align-items:center;gap:12px;margin-bottom:16px}
.hero-card-icon{width:44px;height:44px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:1.1rem}
.hero-card-icon.blue{background:rgba(0,212,255,.15);color:var(--accent)}
.hero-card-icon.green{background:rgba(0,230,118,.15);color:var(--green)}
.hero-card-icon.yellow{background:rgba(255,211,42,.15);color:var(--yellow)}
.hero-card h4{font-size:.95rem;font-weight:600}
.hero-card p{font-size:.82rem;color:var(--muted)}
.hero-stat-row{display:flex;gap:12px}
.hero-stat{flex:1;background:var(--bg3);border-radius:8px;padding:12px;text-align:center}
.hero-stat .val{font-size:1.4rem;font-weight:800;color:var(--accent)}
.hero-stat .lbl{font-size:.72rem;color:var(--muted)}
.floating-badge{position:absolute;background:var(--card);border:1px solid var(--border);border-radius:10px;padding:10px 16px;display:flex;align-items:center;gap:10px;font-size:.82rem;font-weight:600;box-shadow:var(--shadow)}
.floating-badge.top-right{top:-20px;right:-10px}
.floating-badge.bottom-left{bottom:10px;left:-20px}
.floating-badge .icon{font-size:1.1rem}
</style>

<style>
/* ── STATS BAR ── */
.stats-bar{background:var(--bg3);border-top:1px solid var(--border);border-bottom:1px solid var(--border);padding:32px 0}
.stats-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:24px}
.stat-item{text-align:center;padding:16px}
.stat-item .num{font-size:2.4rem;font-weight:800;color:var(--accent);line-height:1}
.stat-item .label{font-size:.85rem;color:var(--muted);margin-top:6px}
.stat-item .icon{font-size:1.4rem;margin-bottom:8px;color:var(--accent)}

/* ── ABOUT ── */
#about{padding:100px 0;background:var(--bg)}
.about-grid{display:grid;grid-template-columns:1fr 1fr;gap:60px;align-items:center}
.about-text .section-sub{margin-bottom:32px}
.about-features{display:flex;flex-direction:column;gap:16px}
.about-feature{display:flex;align-items:flex-start;gap:16px;padding:16px;background:var(--bg3);border:1px solid var(--border);border-radius:var(--radius);transition:border-color .2s}
.about-feature:hover{border-color:var(--accent)}
.about-feature .feat-icon{width:44px;height:44px;min-width:44px;border-radius:10px;background:rgba(0,212,255,.12);color:var(--accent);display:flex;align-items:center;justify-content:center;font-size:1.1rem}
.about-feature h4{font-size:.95rem;font-weight:600;margin-bottom:4px}
.about-feature p{font-size:.83rem;color:var(--muted)}
.about-visual{display:grid;grid-template-columns:1fr 1fr;gap:16px}
.about-stat-card{background:var(--card);border:1px solid var(--border);border-radius:var(--radius);padding:28px 20px;text-align:center;transition:transform .3s,border-color .3s}
.about-stat-card:hover{transform:translateY(-6px);border-color:var(--accent)}
.about-stat-card .big{font-size:2.6rem;font-weight:800;color:var(--accent);line-height:1}
.about-stat-card .desc{font-size:.82rem;color:var(--muted);margin-top:8px}
.about-stat-card.featured{background:linear-gradient(135deg,rgba(0,212,255,.12),rgba(0,153,204,.08));border-color:rgba(0,212,255,.3);grid-column:span 2}
.about-stat-card.featured .big{font-size:3rem}

/* ── SERVICES ── */
#services{padding:100px 0;background:var(--bg2)}
.services-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:24px;margin-top:48px}
.service-card{background:var(--card);border:1px solid var(--border);border-radius:var(--radius);padding:28px;transition:all .3s;position:relative;overflow:hidden}
.service-card::before{content:'';position:absolute;top:0;left:0;right:0;height:3px;background:linear-gradient(90deg,var(--accent),var(--accent2));transform:scaleX(0);transition:transform .3s;transform-origin:left}
.service-card:hover{transform:translateY(-6px);border-color:rgba(0,212,255,.3);box-shadow:0 16px 40px rgba(0,0,0,.4)}
.service-card:hover::before{transform:scaleX(1)}
.service-icon{width:52px;height:52px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:1.3rem;margin-bottom:18px}
.service-icon.blue{background:rgba(0,212,255,.12);color:var(--accent)}
.service-icon.green{background:rgba(0,230,118,.12);color:var(--green)}
.service-icon.purple{background:rgba(123,97,255,.12);color:#7b61ff}
.service-icon.yellow{background:rgba(255,211,42,.12);color:var(--yellow)}
.service-icon.red{background:rgba(255,71,87,.12);color:var(--red)}
.service-icon.teal{background:rgba(0,206,201,.12);color:#00cec9}
.service-card h3{font-size:1.05rem;font-weight:700;margin-bottom:10px}
.service-card p{font-size:.85rem;color:var(--muted);line-height:1.6}
.service-tag{display:inline-block;margin-top:14px;padding:3px 10px;border-radius:12px;font-size:.72rem;font-weight:600}
.service-tag.patient{background:rgba(0,230,118,.12);color:var(--green)}
.service-tag.staff{background:rgba(0,212,255,.12);color:var(--accent)}
.service-tag.admin{background:rgba(255,211,42,.12);color:var(--yellow)}
</style>

<style>
/* ── TESTS ── */
#tests{padding:100px 0;background:var(--bg)}
.tests-filter{display:flex;gap:10px;flex-wrap:wrap;margin:32px 0 24px}
.filter-btn{padding:8px 20px;border-radius:20px;border:1px solid var(--border);background:transparent;color:var(--muted);font-size:.85rem;font-weight:500;cursor:pointer;transition:all .2s}
.filter-btn.active,.filter-btn:hover{background:var(--accent);border-color:var(--accent);color:#0d1b2e}
.tests-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:16px}
.test-card{background:var(--card);border:1px solid var(--border);border-radius:var(--radius);padding:20px;transition:all .25s;cursor:default}
.test-card:hover{border-color:rgba(0,212,255,.4);transform:translateY(-3px)}
.test-card .test-code{font-size:.72rem;font-weight:700;color:var(--accent);letter-spacing:.08em;margin-bottom:8px}
.test-card h4{font-size:.92rem;font-weight:600;margin-bottom:6px}
.test-card .test-cat{font-size:.75rem;color:var(--muted)}
.test-card .test-time{display:flex;align-items:center;gap:5px;font-size:.75rem;color:var(--muted);margin-top:10px}

/* ── HOW IT WORKS ── */
#how{padding:100px 0;background:var(--bg2)}
.how-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:24px;margin-top:56px;position:relative}
.how-grid::before{content:'';position:absolute;top:36px;left:12.5%;right:12.5%;height:2px;background:linear-gradient(90deg,var(--accent),var(--accent2));opacity:.3;z-index:0}
.how-step{text-align:center;position:relative;z-index:1}
.step-num{width:72px;height:72px;border-radius:50%;background:linear-gradient(135deg,var(--accent),var(--accent2));color:#0d1b2e;font-size:1.5rem;font-weight:800;display:flex;align-items:center;justify-content:center;margin:0 auto 20px;box-shadow:0 0 0 8px rgba(0,212,255,.1)}
.how-step h3{font-size:1rem;font-weight:700;margin-bottom:10px}
.how-step p{font-size:.85rem;color:var(--muted);line-height:1.6}

/* ── CONTACT ── */
#contact{padding:100px 0;background:var(--bg)}
.contact-grid{display:grid;grid-template-columns:1fr 1fr;gap:60px;margin-top:48px}
.contact-info{display:flex;flex-direction:column;gap:20px}
.contact-item{display:flex;align-items:flex-start;gap:16px;padding:20px;background:var(--bg3);border:1px solid var(--border);border-radius:var(--radius)}
.contact-item .ci-icon{width:44px;height:44px;min-width:44px;border-radius:10px;background:rgba(0,212,255,.12);color:var(--accent);display:flex;align-items:center;justify-content:center;font-size:1.1rem}
.contact-item h4{font-size:.9rem;font-weight:600;margin-bottom:4px}
.contact-item p{font-size:.83rem;color:var(--muted)}
.faq-list{display:flex;flex-direction:column;gap:12px}
.faq-item{background:var(--bg3);border:1px solid var(--border);border-radius:var(--radius);overflow:hidden}
.faq-q{display:flex;align-items:center;justify-content:space-between;padding:18px 20px;cursor:pointer;font-weight:600;font-size:.92rem;transition:color .2s}
.faq-q:hover{color:var(--accent)}
.faq-q .arrow{transition:transform .3s;color:var(--muted);font-size:.8rem}
.faq-item.open .faq-q .arrow{transform:rotate(180deg)}
.faq-a{max-height:0;overflow:hidden;transition:max-height .35s ease,padding .35s}
.faq-item.open .faq-a{max-height:200px;padding:0 20px 18px}
.faq-a p{font-size:.85rem;color:var(--muted);line-height:1.7}

/* ── CTA SECTION ── */
.cta-section{padding:80px 0;background:linear-gradient(135deg,rgba(0,212,255,.08),rgba(123,97,255,.06));border-top:1px solid var(--border);border-bottom:1px solid var(--border)}
.cta-inner{text-align:center;max-width:640px;margin:0 auto}
.cta-inner h2{font-size:2.4rem;font-weight:800;margin-bottom:16px}
.cta-inner p{color:var(--muted);margin-bottom:32px;font-size:1.05rem}
.cta-btns{display:flex;gap:16px;justify-content:center;flex-wrap:wrap}

/* ── FOOTER ── */
footer{background:var(--card);border-top:1px solid var(--border);padding:60px 0 24px}
.footer-grid{display:grid;grid-template-columns:2fr 1fr 1fr 1fr;gap:40px;margin-bottom:48px}
.footer-brand .nav-brand{margin-bottom:16px}
.footer-brand p{font-size:.85rem;color:var(--muted);line-height:1.7;max-width:280px}
.footer-badges{display:flex;gap:10px;margin-top:20px;flex-wrap:wrap}
.badge{display:inline-flex;align-items:center;gap:6px;padding:5px 12px;border-radius:6px;font-size:.72rem;font-weight:600;border:1px solid}
.badge.green{background:rgba(0,230,118,.08);color:var(--green);border-color:rgba(0,230,118,.25)}
.badge.blue{background:rgba(0,212,255,.08);color:var(--accent);border-color:rgba(0,212,255,.25)}
.footer-col h4{font-size:.9rem;font-weight:700;margin-bottom:16px;color:var(--text)}
.footer-col ul{list-style:none;display:flex;flex-direction:column;gap:10px}
.footer-col ul li a{font-size:.85rem;color:var(--muted);transition:color .2s}
.footer-col ul li a:hover{color:var(--accent)}
.footer-bottom{border-top:1px solid var(--border);padding-top:24px;display:flex;align-items:center;justify-content:space-between;flex-wrap:gap}
.footer-bottom p{font-size:.82rem;color:var(--muted)}
</style>

<style>
/* ── MODAL ── */
.modal-overlay{position:fixed;inset:0;background:rgba(0,0,0,.75);backdrop-filter:blur(6px);z-index:2000;display:flex;align-items:center;justify-content:center;padding:20px;opacity:0;pointer-events:none;transition:opacity .3s}
.modal-overlay.open{opacity:1;pointer-events:all}
.modal{background:var(--bg3);border:1px solid var(--border);border-radius:16px;width:100%;max-width:460px;max-height:90vh;overflow-y:auto;box-shadow:0 24px 64px rgba(0,0,0,.6);transform:translateY(20px);transition:transform .3s}
.modal-overlay.open .modal{transform:translateY(0)}
.modal-header{display:flex;align-items:center;justify-content:space-between;padding:24px 28px 0}
.modal-header .brand{display:flex;align-items:center;gap:10px;font-weight:700;font-size:1rem}
.modal-header .brand .logo-icon{width:34px;height:34px;background:linear-gradient(135deg,var(--accent),var(--accent2));border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:.9rem;color:#0d1b2e}
.modal-close{width:32px;height:32px;border-radius:8px;background:var(--bg);border:1px solid var(--border);color:var(--muted);cursor:pointer;display:flex;align-items:center;justify-content:center;transition:all .2s}
.modal-close:hover{background:var(--red);border-color:var(--red);color:#fff}
.modal-tabs{display:flex;gap:4px;padding:20px 28px 0;border-bottom:1px solid var(--border);margin-bottom:0}
.modal-tab{padding:10px 20px;border-radius:8px 8px 0 0;font-size:.9rem;font-weight:600;cursor:pointer;color:var(--muted);border:none;background:none;transition:all .2s;border-bottom:2px solid transparent;margin-bottom:-1px}
.modal-tab.active{color:var(--accent);border-bottom-color:var(--accent)}
.modal-body{padding:28px}
.modal-panel{display:none}
.modal-panel.active{display:block}
.form-group{margin-bottom:18px}
.form-group label{display:block;font-size:.85rem;font-weight:600;color:var(--muted);margin-bottom:7px}
.form-group input,.form-group select{width:100%;padding:11px 14px;background:var(--bg);border:1px solid var(--border);border-radius:8px;color:var(--text);font-size:.9rem;font-family:inherit;transition:border-color .2s}
.form-group input:focus,.form-group select:focus{outline:none;border-color:var(--accent)}
.form-group input::placeholder{color:var(--muted)}
.form-row{display:grid;grid-template-columns:1fr 1fr;gap:14px}
.input-icon{position:relative}
.input-icon i{position:absolute;left:12px;top:50%;transform:translateY(-50%);color:var(--muted);font-size:.85rem;pointer-events:none}
.input-icon input{padding-left:36px}
.toggle-pw{position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;color:var(--muted);cursor:pointer;font-size:.85rem;padding:2px}
.toggle-pw:hover{color:var(--accent)}
.pw-strength{height:4px;border-radius:2px;background:var(--border);margin-top:6px;overflow:hidden}
.pw-strength-bar{height:100%;border-radius:2px;transition:width .3s,background .3s;width:0}
.pw-hint{font-size:.75rem;color:var(--muted);margin-top:4px}
.match-hint{font-size:.75rem;margin-top:4px}
.match-hint.ok{color:var(--green)}
.match-hint.err{color:var(--red)}
/* Gender radio */
.gender-group{display:flex;gap:12px}
.gender-opt{flex:1;position:relative}
.gender-opt input[type=radio]{position:absolute;opacity:0;width:0;height:0}
.gender-opt label{display:flex;align-items:center;justify-content:center;gap:8px;padding:10px;border:1px solid var(--border);border-radius:8px;cursor:pointer;font-size:.88rem;font-weight:500;color:var(--muted);transition:all .2s;background:var(--bg)}
.gender-opt input[type=radio]:checked + label{border-color:var(--accent);color:var(--accent);background:rgba(0,212,255,.08)}
.gender-opt label:hover{border-color:rgba(0,212,255,.4);color:var(--text)}
/* Forgot password */
.forgot-link{background:none;border:none;color:var(--accent);font-size:.82rem;cursor:pointer;padding:0;text-decoration:underline;text-underline-offset:2px}
.forgot-link:hover{color:var(--accent2)}
.back-link{display:inline-flex;align-items:center;gap:6px;background:none;border:none;color:var(--muted);font-size:.85rem;cursor:pointer;padding:0;margin-bottom:20px;transition:color .2s}
.back-link:hover{color:var(--accent)}
.info-box{background:rgba(0,212,255,.07);border:1px solid rgba(0,212,255,.2);border-radius:8px;padding:14px 16px;font-size:.85rem;color:var(--muted);margin-bottom:18px;line-height:1.6}
.info-box i{color:var(--accent);margin-right:6px}
.alert{padding:12px 16px;border-radius:8px;font-size:.88rem;margin-bottom:16px;display:flex;align-items:flex-start;gap:10px}
.alert-error{background:rgba(255,71,87,.1);border:1px solid rgba(255,71,87,.3);color:#ff6b7a}
.alert-success{background:rgba(0,230,118,.1);border:1px solid rgba(0,230,118,.3);color:var(--green)}
.alert-info{background:rgba(0,212,255,.1);border:1px solid rgba(0,212,255,.3);color:var(--accent)}
.form-footer{display:flex;align-items:center;justify-content:space-between;margin-top:6px;font-size:.82rem;color:var(--muted)}
.divider{display:flex;align-items:center;gap:12px;margin:20px 0;color:var(--muted);font-size:.8rem}
.divider::before,.divider::after{content:'';flex:1;height:1px;background:var(--border)}
.role-badge{display:inline-flex;align-items:center;gap:6px;background:rgba(0,230,118,.1);border:1px solid rgba(0,230,118,.25);color:var(--green);border-radius:6px;padding:6px 12px;font-size:.82rem;font-weight:600;margin-bottom:16px}
</style>

<style>
/* ── RESPONSIVE ── */
@media(max-width:1024px){
  .hero-inner{grid-template-columns:1fr;gap:40px}
  .hero-visual{display:none}
  .about-grid{grid-template-columns:1fr}
  .footer-grid{grid-template-columns:1fr 1fr}
  .how-grid{grid-template-columns:1fr 1fr}
  .how-grid::before{display:none}
}
@media(max-width:768px){
  .nav-links,.nav-actions .btn{display:none}
  .hamburger{display:flex}
  .section-title{font-size:1.7rem}
  .hero-title{font-size:2.2rem}
  .stats-grid{grid-template-columns:1fr 1fr}
  .contact-grid{grid-template-columns:1fr}
  .how-grid{grid-template-columns:1fr 1fr}
  .footer-grid{grid-template-columns:1fr}
  .cta-inner h2{font-size:1.8rem}
  .form-row{grid-template-columns:1fr}
}
@media(max-width:480px){
  .hero-title{font-size:1.8rem}
  .stats-grid{grid-template-columns:1fr 1fr}
  .how-grid{grid-template-columns:1fr}
  .tests-grid{grid-template-columns:1fr 1fr}
  .modal{border-radius:12px}
}
/* scrollbar */
::-webkit-scrollbar{width:6px}
::-webkit-scrollbar-track{background:var(--bg)}
::-webkit-scrollbar-thumb{background:var(--border);border-radius:3px}
::-webkit-scrollbar-thumb:hover{background:var(--muted)}
</style>
</head>

<body>

<!-- ═══════════════════════════════════════════════════════ NAVBAR -->
<nav id="navbar">
  <div class="nav-inner">
    <a href="#home" class="nav-brand">
      <div class="logo-icon"><i class="fas fa-flask"></i></div>
      <div>
        MedLab
        <span class="brand-sub">Tibebe Ghion Specialized Hospital</span>
      </div>
    </a>
    <ul class="nav-links">
      <li><a href="#home" class="active">Home</a></li>
      <li><a href="#about">About</a></li>
      <li><a href="#services">Services</a></li>
      <li><a href="#tests">Tests</a></li>
      <li><a href="#how">How It Works</a></li>
      <li><a href="#contact">Contact</a></li>
    </ul>
    <div class="nav-actions">
      <button class="btn btn-primary btn-sm" id="openModalBtn">
        <i class="fas fa-sign-in-alt"></i> Sign In
      </button>
    </div>
    <button class="hamburger" id="hamburger" aria-label="Toggle menu">
      <span></span><span></span><span></span>
    </button>
  </div>
</nav>

<!-- Mobile menu -->
<div class="mobile-menu" id="mobileMenu">
  <ul>
    <li><a href="#home" onclick="closeMobile()">Home</a></li>
    <li><a href="#about" onclick="closeMobile()">About</a></li>
    <li><a href="#services" onclick="closeMobile()">Services</a></li>
    <li><a href="#tests" onclick="closeMobile()">Tests</a></li>
    <li><a href="#how" onclick="closeMobile()">How It Works</a></li>
    <li><a href="#contact" onclick="closeMobile()">Contact</a></li>
  </ul>
  <button class="btn btn-primary" onclick="openModal('login');closeMobile()">
    <i class="fas fa-sign-in-alt"></i> Sign In
  </button>
</div>


<!-- ═══════════════════════════════════════════════════════ HERO -->
<section id="home">
  <div class="container">
    <div class="hero-inner">
      <div class="hero-text">
        <div class="hero-badge">
          <span class="dot"></span>
          System Online &amp; Operational
        </div>
        <h1 class="hero-title">
          Tibebe Ghion <span>Medical Laboratory</span><br>Management System
        </h1>
        <p class="hero-desc">
          Streamline lab operations, manage patient tests, track equipment, and deliver results — all in one secure, role-based platform built for Tibebe Ghion Medical Laboratory.
        </p>
        <div class="hero-cta">
          <button class="btn btn-primary" onclick="openModal('register')">
            <i class="fas fa-user-plus"></i> Create Patient Account
          </button>
          <button class="btn btn-outline" onclick="openModal('login')">
            <i class="fas fa-sign-in-alt"></i> Sign In
          </button>
        </div>
      </div>
      <div class="hero-visual">
        <div class="floating-badge top-right">
          <span class="icon" style="color:var(--green)"><i class="fas fa-check-circle"></i></span>
          Results Ready
        </div>
        <div class="hero-card">
          <div class="hero-card-header">
            <div class="hero-card-icon blue"><i class="fas fa-vials"></i></div>
            <div><h4>Lab Test Tracking</h4><p>Real-time status updates</p></div>
          </div>
          <div class="hero-stat-row">
            <div class="hero-stat"><div class="val">20+</div><div class="lbl">Test Types</div></div>
            <div class="hero-stat"><div class="val">24/7</div><div class="lbl">Access</div></div>
            <div class="hero-stat"><div class="val">100%</div><div class="lbl">Secure</div></div>
          </div>
        </div>
        <div class="hero-card">
          <div class="hero-card-header">
            <div class="hero-card-icon green"><i class="fas fa-users"></i></div>
            <div><h4>Multi-Role Platform</h4><p>Patient · Technician · Researcher · Admin</p></div>
          </div>
        </div>
        <div class="floating-badge bottom-left">
          <span class="icon" style="color:var(--accent)"><i class="fas fa-shield-alt"></i></span>
          HIPAA-Aligned Security
        </div>
      </div>
    </div>
  </div>
</section>


<!-- ═══════════════════════════════════════════════════════ STATS BAR -->
<div class="stats-bar">
  <div class="container">
    <div class="stats-grid">
      <div class="stat-item">
        <div class="icon"><i class="fas fa-clock"></i></div>
        <div class="num">24/7</div>
        <div class="label">System Availability</div>
      </div>
      <div class="stat-item">
        <div class="icon"><i class="fas fa-user-tag"></i></div>
        <div class="num">4</div>
        <div class="label">User Roles</div>
      </div>
      <div class="stat-item">
        <div class="icon"><i class="fas fa-microscope"></i></div>
        <div class="num">20+</div>
        <div class="label">Lab Tests Available</div>
      </div>
      <div class="stat-item">
        <div class="icon"><i class="fas fa-lock"></i></div>
        <div class="num">100%</div>
        <div class="label">Data Security</div>
      </div>
    </div>
  </div>
</div>


<!-- ═══════════════════════════════════════════════════════ ABOUT -->
<section id="about">
  <div class="container">
    <div class="about-grid">
      <div class="about-text">
        <span class="section-tag">About MedLab</span>
        <h2 class="section-title">Built for <span>Modern</span> Healthcare</h2>
        <p class="section-sub">
          MedLab is a comprehensive laboratory information system designed for Tibebe Ghion Specialized Hospital. It connects patients, lab technicians, researchers, and administrators in a single secure platform.
        </p>
        <div class="about-features">
          <div class="about-feature">
            <div class="feat-icon"><i class="fas fa-shield-alt"></i></div>
            <div>
              <h4>Role-Based Access Control</h4>
              <p>Every user sees only what they need — patients view their results, technicians manage tests, researchers access data, admins control everything.</p>
            </div>
          </div>
          <div class="about-feature">
            <div class="feat-icon"><i class="fas fa-chart-line"></i></div>
            <div>
              <h4>Real-Time Reporting</h4>
              <p>Instant dashboards and audit logs keep every stakeholder informed with up-to-date lab metrics and patient data.</p>
            </div>
          </div>
          <div class="about-feature">
            <div class="feat-icon"><i class="fas fa-database"></i></div>
            <div>
              <h4>Secure Data Management</h4>
              <p>All patient records, test results, and equipment data are stored securely with full audit trails and CSRF protection.</p>
            </div>
          </div>
        </div>
      </div>
      <div class="about-visual">
        <div class="about-stat-card featured">
          <div class="big">Tibebe Ghion</div>
          <div class="desc">Specialized Hospital — Bahir Dar, Ethiopia</div>
        </div>
        <div class="about-stat-card">
          <div class="big">4</div>
          <div class="desc">Specialized User Roles</div>
        </div>
        <div class="about-stat-card">
          <div class="big">20+</div>
          <div class="desc">Lab Test Categories</div>
        </div>
        <div class="about-stat-card">
          <div class="big">∞</div>
          <div class="desc">Patient Records Supported</div>
        </div>
        <div class="about-stat-card">
          <div class="big">100%</div>
          <div class="desc">Audit Logged Actions</div>
        </div>
      </div>
    </div>
  </div>
</section>


<!-- ═══════════════════════════════════════════════════════ SERVICES -->
<section id="services">
  <div class="container">
    <div style="text-align:center">
      <span class="section-tag">What We Offer</span>
      <h2 class="section-title">Our <span>Services</span></h2>
      <p class="section-sub" style="margin:0 auto">From patient registration to result delivery, MedLab covers every step of the laboratory workflow.</p>
    </div>
    <div class="services-grid">
      <div class="service-card">
        <div class="service-icon blue"><i class="fas fa-user-injured"></i></div>
        <h3>Patient Portal</h3>
        <p>Patients can register, book appointments, request lab tests, and view their results securely from any device.</p>
        <span class="service-tag patient">Patient</span>
      </div>
      <div class="service-card">
        <div class="service-icon green"><i class="fas fa-vials"></i></div>
        <h3>Test Management</h3>
        <p>Lab technicians process test requests, record results, and release reports with full workflow tracking.</p>
        <span class="service-tag staff">Technician</span>
      </div>
      <div class="service-card">
        <div class="service-icon purple"><i class="fas fa-flask"></i></div>
        <h3>Research &amp; Experiments</h3>
        <p>Researchers can log experiments, track progress, and manage lab schedules with dedicated research tools.</p>
        <span class="service-tag staff">Researcher</span>
      </div>
      <div class="service-card">
        <div class="service-icon yellow"><i class="fas fa-tools"></i></div>
        <h3>Equipment Management</h3>
        <p>Track all laboratory equipment, schedule maintenance, and monitor calibration status in real time.</p>
        <span class="service-tag admin">Admin</span>
      </div>
      <div class="service-card">
        <div class="service-icon teal"><i class="fas fa-calendar-check"></i></div>
        <h3>Appointment Scheduling</h3>
        <p>Patients book appointments online; staff manage the schedule with conflict detection and status updates.</p>
        <span class="service-tag patient">Patient</span>
      </div>
      <div class="service-card">
        <div class="service-icon red"><i class="fas fa-chart-bar"></i></div>
        <h3>Reports &amp; Analytics</h3>
        <p>Generate detailed reports on test volumes, turnaround times, equipment usage, and patient statistics.</p>
        <span class="service-tag admin">Admin</span>
      </div>
      <div class="service-card">
        <div class="service-icon blue"><i class="fas fa-clipboard-list"></i></div>
        <h3>Audit Logging</h3>
        <p>Every action in the system is logged with timestamps and user details for full accountability and compliance.</p>
        <span class="service-tag admin">Admin</span>
      </div>
      <div class="service-card">
        <div class="service-icon green"><i class="fas fa-file-medical-alt"></i></div>
        <h3>Result Delivery</h3>
        <p>Verified results are released directly to patient dashboards with interpretation and normal range indicators.</p>
        <span class="service-tag patient">Patient</span>
      </div>
    </div>
  </div>
</section>


<!-- ═══════════════════════════════════════════════════════ TESTS -->
<section id="tests">
  <div class="container">
    <div style="text-align:center">
      <span class="section-tag">Lab Catalog</span>
      <h2 class="section-title">Available <span>Lab Tests</span></h2>
      <p class="section-sub" style="margin:0 auto">Our laboratory offers a comprehensive range of diagnostic tests across multiple specialties.</p>
    </div>
    <div class="tests-filter">
      <button class="filter-btn active" data-cat="all">All Tests</button>
      <button class="filter-btn" data-cat="Hematology">Hematology</button>
      <button class="filter-btn" data-cat="Chemistry">Chemistry</button>
      <button class="filter-btn" data-cat="Microbiology">Microbiology</button>
      <button class="filter-btn" data-cat="Immunology">Immunology</button>
      <button class="filter-btn" data-cat="Urinalysis">Urinalysis</button>
    </div>
    <div class="tests-grid" id="testsGrid">
      <div class="test-card" data-cat="Hematology">
        <div class="test-code">HEM-001</div>
        <h4>Complete Blood Count (CBC)</h4>
        <div class="test-cat">Hematology</div>
        <div class="test-time"><i class="fas fa-clock"></i> 2–4 hours</div>
      </div>
      <div class="test-card" data-cat="Hematology">
        <div class="test-code">HEM-002</div>
        <h4>Hemoglobin (Hgb)</h4>
        <div class="test-cat">Hematology</div>
        <div class="test-time"><i class="fas fa-clock"></i> 1–2 hours</div>
      </div>
      <div class="test-card" data-cat="Hematology">
        <div class="test-code">HEM-003</div>
        <h4>Erythrocyte Sedimentation Rate (ESR)</h4>
        <div class="test-cat">Hematology</div>
        <div class="test-time"><i class="fas fa-clock"></i> 1 hour</div>
      </div>
      <div class="test-card" data-cat="Chemistry">
        <div class="test-code">CHE-001</div>
        <h4>Blood Glucose (Fasting)</h4>
        <div class="test-cat">Chemistry</div>
        <div class="test-time"><i class="fas fa-clock"></i> 1–2 hours</div>
      </div>
      <div class="test-card" data-cat="Chemistry">
        <div class="test-code">CHE-002</div>
        <h4>Lipid Profile</h4>
        <div class="test-cat">Chemistry</div>
        <div class="test-time"><i class="fas fa-clock"></i> 2–4 hours</div>
      </div>
      <div class="test-card" data-cat="Chemistry">
        <div class="test-code">CHE-003</div>
        <h4>Liver Function Tests (LFT)</h4>
        <div class="test-cat">Chemistry</div>
        <div class="test-time"><i class="fas fa-clock"></i> 3–5 hours</div>
      </div>
      <div class="test-card" data-cat="Chemistry">
        <div class="test-code">CHE-004</div>
        <h4>Kidney Function Tests (KFT)</h4>
        <div class="test-cat">Chemistry</div>
        <div class="test-time"><i class="fas fa-clock"></i> 3–5 hours</div>
      </div>
      <div class="test-card" data-cat="Chemistry">
        <div class="test-code">CHE-005</div>
        <h4>HbA1c (Glycated Hemoglobin)</h4>
        <div class="test-cat">Chemistry</div>
        <div class="test-time"><i class="fas fa-clock"></i> 2–4 hours</div>
      </div>
      <div class="test-card" data-cat="Microbiology">
        <div class="test-code">MIC-001</div>
        <h4>Blood Culture &amp; Sensitivity</h4>
        <div class="test-cat">Microbiology</div>
        <div class="test-time"><i class="fas fa-clock"></i> 24–72 hours</div>
      </div>
      <div class="test-card" data-cat="Microbiology">
        <div class="test-code">MIC-002</div>
        <h4>Stool Culture</h4>
        <div class="test-cat">Microbiology</div>
        <div class="test-time"><i class="fas fa-clock"></i> 24–48 hours</div>
      </div>
      <div class="test-card" data-cat="Microbiology">
        <div class="test-code">MIC-003</div>
        <h4>Urine Culture &amp; Sensitivity</h4>
        <div class="test-cat">Microbiology</div>
        <div class="test-time"><i class="fas fa-clock"></i> 24–48 hours</div>
      </div>
      <div class="test-card" data-cat="Microbiology">
        <div class="test-code">MIC-004</div>
        <h4>Malaria Rapid Test (RDT)</h4>
        <div class="test-cat">Microbiology</div>
        <div class="test-time"><i class="fas fa-clock"></i> 30 minutes</div>
      </div>
      <div class="test-card" data-cat="Immunology">
        <div class="test-code">IMM-001</div>
        <h4>HIV 1 &amp; 2 Antibody Test</h4>
        <div class="test-cat">Immunology</div>
        <div class="test-time"><i class="fas fa-clock"></i> 1–2 hours</div>
      </div>
      <div class="test-card" data-cat="Immunology">
        <div class="test-code">IMM-002</div>
        <h4>Hepatitis B Surface Antigen (HBsAg)</h4>
        <div class="test-cat">Immunology</div>
        <div class="test-time"><i class="fas fa-clock"></i> 1–2 hours</div>
      </div>
      <div class="test-card" data-cat="Immunology">
        <div class="test-code">IMM-003</div>
        <h4>Hepatitis C Antibody (Anti-HCV)</h4>
        <div class="test-cat">Immunology</div>
        <div class="test-time"><i class="fas fa-clock"></i> 1–2 hours</div>
      </div>
      <div class="test-card" data-cat="Immunology">
        <div class="test-code">IMM-004</div>
        <h4>Thyroid Function (TSH, T3, T4)</h4>
        <div class="test-cat">Immunology</div>
        <div class="test-time"><i class="fas fa-clock"></i> 3–5 hours</div>
      </div>
      <div class="test-card" data-cat="Urinalysis">
        <div class="test-code">URI-001</div>
        <h4>Urinalysis (Routine)</h4>
        <div class="test-cat">Urinalysis</div>
        <div class="test-time"><i class="fas fa-clock"></i> 1 hour</div>
      </div>
      <div class="test-card" data-cat="Urinalysis">
        <div class="test-code">URI-002</div>
        <h4>Urine Pregnancy Test (hCG)</h4>
        <div class="test-cat">Urinalysis</div>
        <div class="test-time"><i class="fas fa-clock"></i> 30 minutes</div>
      </div>
      <div class="test-card" data-cat="Hematology">
        <div class="test-code">HEM-004</div>
        <h4>Blood Group &amp; Rh Typing</h4>
        <div class="test-cat">Hematology</div>
        <div class="test-time"><i class="fas fa-clock"></i> 1–2 hours</div>
      </div>
      <div class="test-card" data-cat="Chemistry">
        <div class="test-code">CHE-006</div>
        <h4>Electrolytes (Na, K, Cl, CO₂)</h4>
        <div class="test-cat">Chemistry</div>
        <div class="test-time"><i class="fas fa-clock"></i> 2–3 hours</div>
      </div>
    </div>
  </div>
</section>


<!-- ═══════════════════════════════════════════════════════ HOW IT WORKS -->
<section id="how">
  <div class="container">
    <div style="text-align:center">
      <span class="section-tag">Process</span>
      <h2 class="section-title">How It <span>Works</span></h2>
      <p class="section-sub" style="margin:0 auto">Getting your lab results is simple, fast, and fully digital.</p>
    </div>
    <div class="how-grid">
      <div class="how-step">
        <div class="step-num">1</div>
        <h3>Create Your Account</h3>
        <p>Register as a patient in under 2 minutes. Provide your name, username, and a secure password to get started.</p>
      </div>
      <div class="how-step">
        <div class="step-num">2</div>
        <h3>Book an Appointment</h3>
        <p>Schedule a lab visit at your convenience. Choose your preferred date and time from available slots.</p>
      </div>
      <div class="how-step">
        <div class="step-num">3</div>
        <h3>Tests Are Processed</h3>
        <p>Our certified lab technicians collect samples, run tests, and record results with full quality control.</p>
      </div>
      <div class="how-step">
        <div class="step-num">4</div>
        <h3>View Your Results</h3>
        <p>Once verified, results appear instantly on your patient dashboard with interpretation and normal ranges.</p>
      </div>
    </div>
  </div>
</section>


<!-- ═══════════════════════════════════════════════════════ CONTACT -->
<section id="contact">
  <div class="container">
    <div style="text-align:center">
      <span class="section-tag">Get In Touch</span>
      <h2 class="section-title">Contact <span>&amp; FAQ</span></h2>
      <p class="section-sub" style="margin:0 auto">Have questions? Find answers below or reach out to our team directly.</p>
    </div>
    <div class="contact-grid">
      <div class="contact-info">
        <div class="contact-item">
          <div class="ci-icon"><i class="fas fa-map-marker-alt"></i></div>
          <div>
            <h4>Location</h4>
            <p>Tibebe Ghion Specialized Hospital<br>Bahir Dar, Amhara Region, Ethiopia</p>
          </div>
        </div>
        <div class="contact-item">
          <div class="ci-icon"><i class="fas fa-phone-alt"></i></div>
          <div>
            <h4>Phone</h4>
            <p>+251 58 220 0000<br>Available Monday – Saturday, 8 AM – 6 PM</p>
          </div>
        </div>
        <div class="contact-item">
          <div class="ci-icon"><i class="fas fa-envelope"></i></div>
          <div>
            <h4>Email</h4>
            <p>lab@tibebghion.et<br>We respond within 24 hours</p>
          </div>
        </div>
        <div class="contact-item">
          <div class="ci-icon"><i class="fas fa-clock"></i></div>
          <div>
            <h4>Lab Hours</h4>
            <p>Monday – Friday: 7:30 AM – 5:00 PM<br>Saturday: 8:00 AM – 1:00 PM</p>
          </div>
        </div>
      </div>
      <div>
        <div class="faq-list">
          <div class="faq-item">
            <div class="faq-q" onclick="toggleFaq(this)">
              How do I register as a patient?
              <i class="fas fa-chevron-down arrow"></i>
            </div>
            <div class="faq-a"><p>Click the "Create Patient Account" button on this page. Fill in your full name, username, email, and password. Your account will be created instantly and you'll be redirected to your dashboard.</p></div>
          </div>
          <div class="faq-item">
            <div class="faq-q" onclick="toggleFaq(this)">
              How do I view my test results?
              <i class="fas fa-chevron-down arrow"></i>
            </div>
            <div class="faq-a"><p>Once you're logged in, navigate to "My Results" in your patient dashboard. Results are available as soon as they are verified and released by the lab technician.</p></div>
          </div>
          <div class="faq-item">
            <div class="faq-q" onclick="toggleFaq(this)">
              Can I book an appointment online?
              <i class="fas fa-chevron-down arrow"></i>
            </div>
            <div class="faq-a"><p>Yes. After logging in to your patient account, go to "Appointments" and select your preferred date and time. You'll receive a confirmation on your dashboard.</p></div>
          </div>
          <div class="faq-item">
            <div class="faq-q" onclick="toggleFaq(this)">
              Is my medical data secure?
              <i class="fas fa-chevron-down arrow"></i>
            </div>
            <div class="faq-a"><p>Absolutely. All data is stored securely with encrypted passwords, CSRF protection, and role-based access control. Only authorized personnel can access your records.</p></div>
          </div>
          <div class="faq-item">
            <div class="faq-q" onclick="toggleFaq(this)">
              I forgot my password. What should I do?
              <i class="fas fa-chevron-down arrow"></i>
            </div>
            <div class="faq-a"><p>Click "Forgot Password?" on the Sign In form. Enter your username and the email address linked to your account — you can reset your password immediately without contacting anyone.</p></div>
          </div>
          <div class="faq-item">
            <div class="faq-q" onclick="toggleFaq(this)">
              Who can use this system?
              <i class="fas fa-chevron-down arrow"></i>
            </div>
            <div class="faq-a"><p>The system supports four roles: Patients (self-register), Lab Technicians, Researchers, and Administrators. Staff accounts are created by the system administrator.</p></div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>


<!-- ═══════════════════════════════════════════════════════ CTA -->
<div class="cta-section">
  <div class="container">
    <div class="cta-inner">
      <h2>Ready to Get <span style="color:var(--accent)">Started?</span></h2>
      <p>Join MedLab today and experience seamless laboratory management. Create your patient account in under 2 minutes.</p>
      <div class="cta-btns">
        <button class="btn btn-primary" onclick="openModal('register')">
          <i class="fas fa-user-plus"></i> Create Free Account
        </button>
        <button class="btn btn-outline" onclick="openModal('login')">
          <i class="fas fa-sign-in-alt"></i> Sign In
        </button>
      </div>
    </div>
  </div>
</div>

<!-- ═══════════════════════════════════════════════════════ FOOTER -->
<footer>
  <div class="container">
    <div class="footer-grid">
      <div class="footer-brand">
        <a href="#home" class="nav-brand">
          <div class="logo-icon"><i class="fas fa-flask"></i></div>
          <div>MedLab <span class="brand-sub">Tibebe Ghion Specialized Hospital</span></div>
        </a>
        <p>A comprehensive laboratory information system connecting patients, technicians, researchers, and administrators in one secure platform.</p>
        <div class="footer-badges">
          <span class="badge green"><i class="fas fa-check-circle"></i> HIPAA-Aligned</span>
          <span class="badge blue"><i class="fas fa-lock"></i> Secure</span>
          <span class="badge green"><i class="fas fa-server"></i> 24/7 Uptime</span>
        </div>
      </div>
      <div class="footer-col">
        <h4>Navigation</h4>
        <ul>
          <li><a href="#home">Home</a></li>
          <li><a href="#about">About</a></li>
          <li><a href="#services">Services</a></li>
          <li><a href="#tests">Lab Tests</a></li>
          <li><a href="#how">How It Works</a></li>
          <li><a href="#contact">Contact</a></li>
        </ul>
      </div>
      <div class="footer-col">
        <h4>Services</h4>
        <ul>
          <li><a href="#services">Patient Portal</a></li>
          <li><a href="#services">Test Management</a></li>
          <li><a href="#services">Equipment Tracking</a></li>
          <li><a href="#services">Appointments</a></li>
          <li><a href="#services">Reports</a></li>
          <li><a href="#services">Audit Logs</a></li>
        </ul>
      </div>
      <div class="footer-col">
        <h4>Contact</h4>
        <ul>
          <li><a href="#">Bahir Dar, Ethiopia</a></li>
          <li><a href="tel:+251582200000">+251 58 220 0000</a></li>
          <li><a href="mailto:lab@tibebghion.et">lab@tibebghion.et</a></li>
          <li><a href="#">Mon–Fri: 7:30 AM – 5 PM</a></li>
          <li><a href="#">Sat: 8 AM – 1 PM</a></li>
        </ul>
      </div>
    </div>
    <div class="footer-bottom">
      <p>&copy; <?php echo date('Y'); ?> MedLab — Tibebe Ghion Specialized Hospital. All rights reserved.</p>
      <p style="color:var(--muted);font-size:.78rem">Tibebe Ghion Medical Laboratory Management System v1.0</p>
    </div>
  </div>
</footer>


<!-- ═══════════════════════════════════════════════════════ AUTH MODAL -->
<div class="modal-overlay" id="authModal" role="dialog" aria-modal="true" aria-label="Authentication">
  <div class="modal">
    <div class="modal-header">
      <div class="brand">
        <div class="logo-icon"><i class="fas fa-flask"></i></div>
        MedLab
      </div>
      <button class="modal-close" onclick="closeModal()" aria-label="Close"><i class="fas fa-times"></i></button>
    </div>

    <!-- Tabs (Login / Register) — hidden when forgot-password panel is active -->
    <div class="modal-tabs" id="modalTabs">
      <button class="modal-tab" id="tabLogin" onclick="switchTab('login')">Sign In</button>
      <button class="modal-tab" id="tabRegister" onclick="switchTab('register')">Register</button>
    </div>

    <div class="modal-body">

      <!-- ── LOGIN PANEL ── -->
      <div class="modal-panel" id="panelLogin">
        <?php if ($error && $openTab === 'login'): ?>
        <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        <form method="POST" action="<?php echo BASE_URL; ?>/index.php" novalidate>
          <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf); ?>">
          <input type="hidden" name="action" value="login">
          <div class="form-group">
            <label for="login_username">Username</label>
            <div class="input-icon">
              <i class="fas fa-user"></i>
              <input type="text" id="login_username" name="username" placeholder="Enter your username" required autocomplete="username">
            </div>
          </div>
          <div class="form-group">
            <label for="login_password">Password</label>
            <div class="input-icon" style="position:relative">
              <i class="fas fa-lock"></i>
              <input type="password" id="login_password" name="password" placeholder="Enter your password" required autocomplete="current-password">
              <button type="button" class="toggle-pw" onclick="togglePassword('login_password',this)" aria-label="Toggle password visibility"><i class="fas fa-eye"></i></button>
            </div>
          </div>
          <div class="form-footer" style="margin-bottom:18px">
            <label style="display:flex;align-items:center;gap:6px;cursor:pointer;font-size:.82rem">
              <input type="checkbox" style="width:auto"> Remember me
            </label>
            <button type="button" class="forgot-link"
                    onclick="window.location.href='<?= BASE_URL ?>/pages/reset_password.php'">
                Forgot Password?
            </button>
          </div>
          <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center">
            <i class="fas fa-sign-in-alt"></i> Sign In
          </button>
        </form>
        <div class="divider">or</div>
        <p style="text-align:center;font-size:.85rem;color:var(--muted)">
          Don't have an account?
          <button type="button" onclick="switchTab('register')" style="background:none;border:none;color:var(--accent);cursor:pointer;font-size:.85rem;font-weight:600">Create one</button>
        </p>
      </div>

      <!-- ── REGISTER PANEL ── -->
      <div class="modal-panel" id="panelRegister">
        <?php if ($registerError): ?>
        <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($registerError, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>
        <div class="role-badge"><i class="fas fa-user-injured"></i> Registering as: Patient</div>
        <form method="POST" action="<?= BASE_URL ?>/index.php" novalidate id="regForm">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
          <input type="hidden" name="action" value="register">
          <div class="form-group">
            <label for="reg_fullname">Full Name <span style="color:var(--red)">*</span></label>
            <div class="input-icon">
              <i class="fas fa-id-card"></i>
              <input type="text" id="reg_fullname" name="full_name"
                     placeholder="Your full name" required autocomplete="name"
                     value="<?= htmlspecialchars($old['full_name'], ENT_QUOTES, 'UTF-8') ?>">
            </div>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label for="reg_username">Username <span style="color:var(--red)">*</span></label>
              <div class="input-icon">
                <i class="fas fa-user"></i>
                <input type="text" id="reg_username" name="username"
                       placeholder="Choose a username" required autocomplete="username"
                       value="<?= htmlspecialchars($old['username'], ENT_QUOTES, 'UTF-8') ?>">
              </div>
            </div>
            <div class="form-group">
              <label for="reg_email">Email</label>
              <div class="input-icon">
                <i class="fas fa-envelope"></i>
                <input type="email" id="reg_email" name="email"
                       placeholder="Optional" autocomplete="email"
                       value="<?= htmlspecialchars($old['email'], ENT_QUOTES, 'UTF-8') ?>">
              </div>
            </div>
          </div>
          <div class="form-group">
            <label>Gender</label>
            <div class="gender-group">
              <div class="gender-opt">
                <input type="radio" id="gender_male" name="gender" value="Male"
                       <?= $old['gender'] === 'Male' ? 'checked' : '' ?>>
                <label for="gender_male"><i class="fas fa-mars"></i> Male</label>
              </div>
              <div class="gender-opt">
                <input type="radio" id="gender_female" name="gender" value="Female"
                       <?= $old['gender'] === 'Female' ? 'checked' : '' ?>>
                <label for="gender_female"><i class="fas fa-venus"></i> Female</label>
              </div>
            </div>
          </div>
          <div class="form-group">
            <label for="reg_password">Password <span style="color:var(--red)">*</span></label>
            <div class="input-icon" style="position:relative">
              <i class="fas fa-lock"></i>
              <input type="password" id="reg_password" name="password"
                     placeholder="Min. 6 characters" required autocomplete="new-password"
                     oninput="checkStrength(this)">
              <button type="button" class="toggle-pw" onclick="togglePassword('reg_password',this)"
                      aria-label="Toggle password visibility"><i class="fas fa-eye"></i></button>
            </div>
            <div class="pw-strength"><div class="pw-strength-bar" id="pwBar"></div></div>
            <div class="pw-hint" id="pwHint"></div>
          </div>
          <div class="form-group">
            <label for="reg_confirm">Confirm Password <span style="color:var(--red)">*</span></label>
            <div class="input-icon" style="position:relative">
              <i class="fas fa-lock"></i>
              <input type="password" id="reg_confirm" name="confirm"
                     placeholder="Repeat your password" required autocomplete="new-password"
                     oninput="checkMatch()">
              <button type="button" class="toggle-pw" onclick="togglePassword('reg_confirm',this)"
                      aria-label="Toggle password visibility"><i class="fas fa-eye"></i></button>
            </div>
            <div class="match-hint" id="matchHint"></div>
          </div>
          <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center">
            <i class="fas fa-user-plus"></i> Create Account
          </button>
        </form>
        <div class="divider">or</div>
        <p style="text-align:center;font-size:.85rem;color:var(--muted)">
          Already have an account?
          <button type="button" onclick="switchTab('login')" style="background:none;border:none;color:var(--accent);cursor:pointer;font-size:.85rem;font-weight:600">Sign in</button>
        </p>
      </div>

      <!-- ── FORGOT PASSWORD PANEL ── -->
      <div class="modal-panel" id="panelForgot">
        <button type="button" class="back-link" onclick="hideForgot()">
          <i class="fas fa-arrow-left"></i> Back to Sign In
        </button>
        <h3 style="font-size:1.1rem;font-weight:700;margin-bottom:8px">Reset Password</h3>
        <p style="font-size:.85rem;color:var(--muted);margin-bottom:20px">Enter your email address and we'll guide you on how to reset your password.</p>
        <div class="info-box">
          <i class="fas fa-info-circle"></i>
          Password resets are handled by the system administrator. After submitting, please contact the lab admin directly.
        </div>
        <div id="forgotForm">
          <div class="form-group">
            <label for="forgot_email">Email Address</label>
            <div class="input-icon">
              <i class="fas fa-envelope"></i>
              <input type="email" id="forgot_email" placeholder="Enter your registered email">
            </div>
          </div>
          <button type="button" class="btn btn-primary" style="width:100%;justify-content:center" onclick="submitForgot()">
            <i class="fas fa-paper-plane"></i> Submit Request
          </button>
        </div>
        <div id="forgotSuccess" style="display:none">
          <div class="alert alert-success">
            <i class="fas fa-check-circle"></i>
            <div>
              <strong>Request Received</strong><br>
              Please contact your administrator to reset your password.<br>
              <span style="font-size:.8rem">Email: lab@tibebghion.et &nbsp;|&nbsp; Phone: +251 58 220 0000</span>
            </div>
          </div>
          <button type="button" class="btn btn-outline" style="width:100%;justify-content:center;margin-top:12px" onclick="hideForgot()">
            <i class="fas fa-arrow-left"></i> Back to Sign In
          </button>
        </div>
      </div>

    </div><!-- /modal-body -->
  </div><!-- /modal -->
</div><!-- /modal-overlay -->


<script>
// ── Modal state from PHP ──────────────────────────────────────────────────
const _openModal = <?= $openModal ?>;
const _openTab   = <?= json_encode($openTab) ?>;

// ── Modal open / close ────────────────────────────────────────────────────
function openModal(tab) {
  document.getElementById('authModal').classList.add('open');
  document.body.style.overflow = 'hidden';
  switchTab(tab || 'login');
  hideForgot(true); // ensure forgot panel is hidden when opening fresh
}
function closeModal() {
  document.getElementById('authModal').classList.remove('open');
  document.body.style.overflow = '';
}
// Close on overlay click
document.getElementById('authModal').addEventListener('click', function(e) {
  if (e.target === this) closeModal();
});
// Close on Escape
document.addEventListener('keydown', function(e) {
  if (e.key === 'Escape') closeModal();
});

// ── Tab switching ─────────────────────────────────────────────────────────
function switchTab(tab) {
  ['login','register'].forEach(function(t) {
    document.getElementById('panel' + t.charAt(0).toUpperCase() + t.slice(1)).classList.remove('active');
    document.getElementById('tab' + t.charAt(0).toUpperCase() + t.slice(1)).classList.remove('active');
  });
  var panel = document.getElementById('panel' + tab.charAt(0).toUpperCase() + tab.slice(1));
  var tabEl = document.getElementById('tab' + tab.charAt(0).toUpperCase() + tab.slice(1));
  if (panel) panel.classList.add('active');
  if (tabEl) tabEl.classList.add('active');
  document.getElementById('modalTabs').style.display = '';
  document.getElementById('panelForgot').classList.remove('active');
}

// ── Forgot password ───────────────────────────────────────────────────────
function showForgot() {
  document.getElementById('panelLogin').classList.remove('active');
  document.getElementById('panelRegister').classList.remove('active');
  document.getElementById('panelForgot').classList.add('active');
  document.getElementById('modalTabs').style.display = 'none';
  document.getElementById('forgotForm').style.display = '';
  document.getElementById('forgotSuccess').style.display = 'none';
  document.getElementById('forgot_email').value = '';
}
function hideForgot(silent) {
  document.getElementById('panelForgot').classList.remove('active');
  document.getElementById('modalTabs').style.display = '';
  if (!silent) switchTab('login');
}
function submitForgot() {
  var email = document.getElementById('forgot_email').value.trim();
  if (!email) {
    document.getElementById('forgot_email').focus();
    return;
  }
  document.getElementById('forgotForm').style.display = 'none';
  document.getElementById('forgotSuccess').style.display = '';
}

// ── Password toggle ───────────────────────────────────────────────────────
function togglePassword(id, btn) {
  var inp = document.getElementById(id);
  var icon = btn.querySelector('i');
  if (inp.type === 'password') {
    inp.type = 'text';
    icon.className = 'fas fa-eye-slash';
  } else {
    inp.type = 'password';
    icon.className = 'fas fa-eye';
  }
}

// ── Password strength ─────────────────────────────────────────────────────
function checkStrength(inp) {
  var v = inp.value;
  var bar = document.getElementById('pwBar');
  var hint = document.getElementById('pwHint');
  var score = 0;
  if (v.length >= 6) score++;
  if (v.length >= 10) score++;
  if (/[A-Z]/.test(v)) score++;
  if (/[0-9]/.test(v)) score++;
  if (/[^A-Za-z0-9]/.test(v)) score++;
  var colors = ['#ff4757','#ff6b35','#ffd32a','#7bed9f','#00e676'];
  var labels = ['Very Weak','Weak','Fair','Good','Strong'];
  var pct = (score / 5) * 100;
  bar.style.width = pct + '%';
  bar.style.background = colors[score - 1] || '#ff4757';
  hint.textContent = v.length ? labels[score - 1] || 'Very Weak' : '';
  hint.style.color = colors[score - 1] || '#ff4757';
  checkMatch();
}

// ── Password match ────────────────────────────────────────────────────────
function checkMatch() {
  var pw = document.getElementById('reg_password').value;
  var cf = document.getElementById('reg_confirm').value;
  var hint = document.getElementById('matchHint');
  if (!cf) { hint.textContent = ''; return; }
  if (pw === cf) {
    hint.textContent = '✓ Passwords match';
    hint.className = 'match-hint ok';
  } else {
    hint.textContent = '✗ Passwords do not match';
    hint.className = 'match-hint err';
  }
}

// ── Navbar scroll ─────────────────────────────────────────────────────────
var navbar = document.getElementById('navbar');
window.addEventListener('scroll', function() {
  if (window.scrollY > 20) {
    navbar.classList.add('scrolled');
  } else {
    navbar.classList.remove('scrolled');
  }
  updateActiveNav();
}, { passive: true });

// ── Active nav link on scroll ─────────────────────────────────────────────
function updateActiveNav() {
  var sections = ['home','about','services','tests','how','contact'];
  var scrollY = window.scrollY + 100;
  var current = 'home';
  sections.forEach(function(id) {
    var el = document.getElementById(id);
    if (el && el.offsetTop <= scrollY) current = id;
  });
  document.querySelectorAll('.nav-links a').forEach(function(a) {
    a.classList.toggle('active', a.getAttribute('href') === '#' + current);
  });
}

// ── Mobile menu ───────────────────────────────────────────────────────────
var hamburger = document.getElementById('hamburger');
var mobileMenu = document.getElementById('mobileMenu');
hamburger.addEventListener('click', function() {
  hamburger.classList.toggle('open');
  mobileMenu.classList.toggle('open');
});
function closeMobile() {
  hamburger.classList.remove('open');
  mobileMenu.classList.remove('open');
}

// ── Test filter ───────────────────────────────────────────────────────────
document.querySelectorAll('.filter-btn').forEach(function(btn) {
  btn.addEventListener('click', function() {
    document.querySelectorAll('.filter-btn').forEach(function(b) { b.classList.remove('active'); });
    this.classList.add('active');
    var cat = this.dataset.cat;
    document.querySelectorAll('.test-card').forEach(function(card) {
      card.style.display = (cat === 'all' || card.dataset.cat === cat) ? '' : 'none';
    });
  });
});

// ── FAQ accordion ─────────────────────────────────────────────────────────
function toggleFaq(el) {
  var item = el.closest('.faq-item');
  var isOpen = item.classList.contains('open');
  document.querySelectorAll('.faq-item.open').forEach(function(i) { i.classList.remove('open'); });
  if (!isOpen) item.classList.add('open');
}

// ── Auto-open modal if POST ───────────────────────────────────────────────
if (_openModal) {
  openModal(_openTab);
}

// ── Sign In button ────────────────────────────────────────────────────────
document.getElementById('openModalBtn').addEventListener('click', function() {
  openModal('login');
});
</script>
</body>
</html>