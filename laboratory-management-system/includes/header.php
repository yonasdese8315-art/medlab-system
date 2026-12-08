<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle ?? 'MedLab', ENT_QUOTES, 'UTF-8') ?> | Tibebe Ghion Laboratory</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>

<!-- Mobile overlay -->
<div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>

<?php require_once __DIR__ . '/navbar.php'; ?>

<div class="page-wrapper">

    <!-- ── Top Bar ──────────────────────────────────────── -->
    <header class="topbar">
        <div class="topbar-left">
            <button class="topbar-hamburger" onclick="toggleSidebar()" aria-label="Toggle navigation">
                <i class="fas fa-bars"></i>
            </button>
            <div class="topbar-breadcrumb">
                <span class="topbar-page-title">
                    <?= htmlspecialchars($pageTitle ?? 'MedLab', ENT_QUOTES, 'UTF-8') ?>
                </span>
            </div>
        </div>
        <div class="topbar-right">
            <div class="topbar-meta">
                <span class="topbar-date">
                    <i class="fas fa-calendar-day"></i>
                    <?= date('D, M j Y') ?>
                </span>
                <span class="topbar-divider"></span>
                <span class="topbar-time" id="liveClock">
                    <i class="fas fa-clock"></i>
                    <?= date('g:i A') ?>
                </span>
            </div>
            <a href="<?= BASE_URL ?>/index.php?logout=1" class="topbar-logout" title="Sign out">
                <i class="fas fa-sign-out-alt"></i>
            </a>
        </div>
    </header>

    <!-- ── Page Content ─────────────────────────────────── -->
    <main class="main-content">

<?php if (!empty($_SESSION['_access_error'])): ?>
<div class="alert alert-danger" data-auto-dismiss>
    <i class="fas fa-lock"></i>
    <?= htmlspecialchars($_SESSION['_access_error'], ENT_QUOTES, 'UTF-8') ?>
</div>
<?php unset($_SESSION['_access_error']); ?>
<?php endif; ?>
