<?php
/**
 * MedLab — Sidebar Navigation
 * Tibebe Ghion Specialized Hospital
 */

$current  = basename($_SERVER['PHP_SELF']);
$userRole = $_SESSION['user_role'] ?? '';
$userName = $_SESSION['user_name'] ?? 'User';

// Normalize role to handle any case inconsistencies
$roleMap = ['admin'=>'Admin','researcher'=>'Researcher','technician'=>'Technician','patient'=>'Patient','doctor'=>'Doctor'];
if (isset($roleMap[strtolower($userRole)])) {
    $userRole = $roleMap[strtolower($userRole)];
}
// Any role that is NOT Admin/Researcher/Technician/Doctor → treat as Patient
if (!in_array($userRole, ['Admin','Researcher','Technician','Doctor'], true)) {
    $userRole = 'Patient';
}
$_SESSION['user_role'] = $userRole; // keep session in sync

// Role-specific dashboard link
$dashLink  = BASE_URL . '/pages/dashboard.php';
if ($userRole === 'Researcher')  $dashLink = BASE_URL . '/pages/researcher_dashboard.php';
elseif ($userRole === 'Technician') $dashLink = BASE_URL . '/pages/technician_dashboard.php';
elseif ($userRole === 'Doctor')     $dashLink = BASE_URL . '/pages/doctor_dashboard.php';
elseif ($userRole === 'Patient')    $dashLink = BASE_URL . '/pages/patient_dashboard.php';

$dashPages = ['dashboard.php','researcher_dashboard.php','technician_dashboard.php','doctor_dashboard.php','patient_dashboard.php'];

$roleConfig = match ($userRole) {
    'Admin'      => ['label'=>'Administrator','cls'=>'role-admin',      'icon'=>'fa-user-shield',   'color'=>'#f87171'],
    'Researcher' => ['label'=>'Researcher',   'cls'=>'role-researcher', 'icon'=>'fa-user-graduate', 'color'=>'#60a5fa'],
    'Technician' => ['label'=>'Technician',   'cls'=>'role-technician', 'icon'=>'fa-user-cog',      'color'=>'#4ade80'],
    'Doctor'     => ['label'=>'Doctor',       'cls'=>'role-doctor',     'icon'=>'fa-user-md',       'color'=>'#a78bfa'],
    'Patient'    => ['label'=>'Patient',      'cls'=>'role-patient',    'icon'=>'fa-user-injured',  'color'=>'#fbbf24'],
    default      => ['label'=>$userRole,      'cls'=>'role-researcher', 'icon'=>'fa-user',          'color'=>'#94a3b8'],
};

$nameParts = explode(' ', trim($userName));
$initials  = strtoupper(mb_substr($nameParts[0], 0, 1));
if (count($nameParts) > 1) $initials .= strtoupper(mb_substr(end($nameParts), 0, 1));

function navActive(string $current, string|array $pages): string {
    return in_array($current, (array)$pages, true) ? ' active' : '';
}

$profileLink = ($userRole === 'Patient')
    ? BASE_URL . '/pages/patient_profile.php'
    : BASE_URL . '/pages/profile.php';
$profilePage = ($userRole === 'Patient') ? 'patient_profile.php' : 'profile.php';
?>

<aside class="sidebar" id="appSidebar" role="navigation" aria-label="Main navigation">

    <!-- Brand -->
    <a href="<?= $dashLink ?>" class="sidebar-brand" aria-label="MedLab Home">
        <div class="brand-icon"><i class="fas fa-microscope" aria-hidden="true"></i></div>
        <div class="brand-text">
            <strong>MedLab</strong>
            <small>Tibebe Ghion Hospital</small>
        </div>
    </a>

    <!-- User Card -->
    <div class="sidebar-user">
        <div class="sidebar-avatar <?= $roleConfig['cls'] ?>" aria-hidden="true">
            <?= htmlspecialchars($initials, ENT_QUOTES, 'UTF-8') ?>
        </div>
        <div class="sidebar-user-info">
            <span class="u-name" title="<?= htmlspecialchars($userName, ENT_QUOTES, 'UTF-8') ?>">
                <?= htmlspecialchars($userName, ENT_QUOTES, 'UTF-8') ?>
            </span>
            <span class="u-role <?= $roleConfig['cls'] ?>">
                <i class="fas <?= $roleConfig['icon'] ?>" aria-hidden="true"></i>
                <?= htmlspecialchars($roleConfig['label'], ENT_QUOTES, 'UTF-8') ?>
            </span>
        </div>
        <a href="<?= $profileLink ?>"
           class="sidebar-user-edit<?= navActive($current, $profilePage) ?>"
           title="Edit profile" aria-label="Edit profile">
            <i class="fas fa-pen" aria-hidden="true"></i>
        </a>
    </div>

    <!-- Navigation -->
    <nav class="sidebar-nav" aria-label="Site navigation">

    <?php if ($userRole === 'Patient'): ?>
    <!-- ══════════ PATIENT MENU ══════════ -->
        <div class="nav-section">
            <span class="nav-section-label">Overview</span>
            <a href="<?= $dashLink ?>" class="nav-item<?= navActive($current, $dashPages) ?>">
                <span class="nav-icon"><i class="fas fa-heartbeat" aria-hidden="true"></i></span>
                <span class="nav-label">My Dashboard</span>
            </a>
        </div>

        <div class="nav-section">
            <span class="nav-section-label">My Health</span>
            <a href="<?= BASE_URL ?>/pages/patient_tests.php"
               class="nav-item<?= navActive($current, 'patient_tests.php') ?>">
                <span class="nav-icon"><i class="fas fa-flask" aria-hidden="true"></i></span>
                <span class="nav-label">My Tests</span>
            </a>
            <a href="<?= BASE_URL ?>/pages/patient_results.php"
               class="nav-item<?= navActive($current, 'patient_results.php') ?>">
                <span class="nav-icon"><i class="fas fa-file-medical-alt" aria-hidden="true"></i></span>
                <span class="nav-label">My Results</span>
            </a>
            <a href="<?= BASE_URL ?>/pages/patient_appointments.php"
               class="nav-item<?= navActive($current, 'patient_appointments.php') ?>">
                <span class="nav-icon"><i class="fas fa-calendar-check" aria-hidden="true"></i></span>
                <span class="nav-label">My Appointments</span>
            </a>
        </div>

    <?php elseif ($userRole === 'Technician'): ?>
    <!-- ══════════ TECHNICIAN MENU ══════════ -->
        <div class="nav-section">
            <span class="nav-section-label">Overview</span>
            <a href="<?= $dashLink ?>" class="nav-item<?= navActive($current, $dashPages) ?>">
                <span class="nav-icon"><i class="fas fa-tachometer-alt" aria-hidden="true"></i></span>
                <span class="nav-label">Dashboard</span>
            </a>
        </div>

        <div class="nav-section">
            <span class="nav-section-label">Patient Tests</span>
            <a href="<?= BASE_URL ?>/pages/test_requests.php"
               class="nav-item<?= navActive($current, 'test_requests.php') ?>">
                <span class="nav-icon"><i class="fas fa-vials" aria-hidden="true"></i></span>
                <span class="nav-label">Test Requests</span>
            </a>
            <a href="<?= BASE_URL ?>/pages/appointments.php"
               class="nav-item<?= navActive($current, 'appointments.php') ?>">
                <span class="nav-icon"><i class="fas fa-calendar-check" aria-hidden="true"></i></span>
                <span class="nav-label">Appointments</span>
            </a>
        </div>

        <div class="nav-section">
            <span class="nav-section-label">Laboratory</span>
            <a href="<?= BASE_URL ?>/pages/equipment.php"
               class="nav-item<?= navActive($current, ['equipment.php','view_equipment.php']) ?>">
                <span class="nav-icon"><i class="fas fa-flask" aria-hidden="true"></i></span>
                <span class="nav-label">Equipment</span>
            </a>
            <a href="<?= BASE_URL ?>/pages/lab_schedule.php"
               class="nav-item<?= navActive($current, 'lab_schedule.php') ?>">
                <span class="nav-icon"><i class="fas fa-calendar-alt" aria-hidden="true"></i></span>
                <span class="nav-label">Schedule</span>
            </a>
            <a href="<?= BASE_URL ?>/pages/experiments.php"
               class="nav-item<?= navActive($current, ['experiments.php','view_experiment.php']) ?>">
                <span class="nav-icon"><i class="fas fa-vial" aria-hidden="true"></i></span>
                <span class="nav-label">Experiments</span>
            </a>
        </div>

        <div class="nav-section">
            <span class="nav-section-label">Analytics</span>
            <a href="<?= BASE_URL ?>/pages/reports.php"
               class="nav-item<?= navActive($current, 'reports.php') ?>">
                <span class="nav-icon"><i class="fas fa-chart-bar" aria-hidden="true"></i></span>
                <span class="nav-label">Reports</span>
            </a>
        </div>

    <?php elseif ($userRole === 'Researcher'): ?>
    <!-- ══════════ RESEARCHER MENU ══════════ -->
        <div class="nav-section">
            <span class="nav-section-label">Overview</span>
            <a href="<?= $dashLink ?>" class="nav-item<?= navActive($current, $dashPages) ?>">
                <span class="nav-icon"><i class="fas fa-tachometer-alt" aria-hidden="true"></i></span>
                <span class="nav-label">Dashboard</span>
            </a>
        </div>

        <div class="nav-section">
            <span class="nav-section-label">Research</span>
            <a href="<?= BASE_URL ?>/pages/experiments.php"
               class="nav-item<?= navActive($current, ['experiments.php','view_experiment.php']) ?>">
                <span class="nav-icon"><i class="fas fa-vial" aria-hidden="true"></i></span>
                <span class="nav-label">Experiments</span>
            </a>
            <a href="<?= BASE_URL ?>/pages/lab_schedule.php"
               class="nav-item<?= navActive($current, 'lab_schedule.php') ?>">
                <span class="nav-icon"><i class="fas fa-calendar-alt" aria-hidden="true"></i></span>
                <span class="nav-label">Schedule</span>
            </a>
            <a href="<?= BASE_URL ?>/pages/equipment.php"
               class="nav-item<?= navActive($current, ['equipment.php','view_equipment.php']) ?>">
                <span class="nav-icon"><i class="fas fa-flask" aria-hidden="true"></i></span>
                <span class="nav-label">Equipment</span>
            </a>
        </div>

        <div class="nav-section">
            <span class="nav-section-label">Analytics</span>
            <a href="<?= BASE_URL ?>/pages/reports.php"
               class="nav-item<?= navActive($current, 'reports.php') ?>">
                <span class="nav-icon"><i class="fas fa-chart-bar" aria-hidden="true"></i></span>
                <span class="nav-label">Reports</span>
            </a>
        </div>

    <?php elseif ($userRole === 'Doctor'): ?>
    <!-- ══════════ DOCTOR MENU ══════════ -->
        <div class="nav-section">
            <span class="nav-section-label">Overview</span>
            <a href="<?= $dashLink ?>" class="nav-item<?= navActive($current, $dashPages) ?>">
                <span class="nav-icon"><i class="fas fa-tachometer-alt" aria-hidden="true"></i></span>
                <span class="nav-label">Dashboard</span>
            </a>
        </div>

        <div class="nav-section">
            <span class="nav-section-label">Patient Care</span>
            <a href="<?= BASE_URL ?>/pages/doctor_patients.php"
               class="nav-item<?= navActive($current, 'doctor_patients.php') ?>">
                <span class="nav-icon"><i class="fas fa-user-injured" aria-hidden="true"></i></span>
                <span class="nav-label">My Patients</span>
            </a>
            <a href="<?= BASE_URL ?>/pages/doctor_order_test.php"
               class="nav-item<?= navActive($current, 'doctor_order_test.php') ?>">
                <span class="nav-icon"><i class="fas fa-flask" aria-hidden="true"></i></span>
                <span class="nav-label">Order Lab Test</span>
            </a>
            <a href="<?= BASE_URL ?>/pages/doctor_results.php"
               class="nav-item<?= navActive($current, 'doctor_results.php') ?>">
                <span class="nav-icon"><i class="fas fa-file-medical-alt" aria-hidden="true"></i></span>
                <span class="nav-label">Lab Results</span>
            </a>
            <a href="<?= BASE_URL ?>/pages/appointments.php"
               class="nav-item<?= navActive($current, 'appointments.php') ?>">
                <span class="nav-icon"><i class="fas fa-calendar-check" aria-hidden="true"></i></span>
                <span class="nav-label">Appointments</span>
            </a>
        </div>

        <div class="nav-section">
            <span class="nav-section-label">Analytics</span>
            <a href="<?= BASE_URL ?>/pages/reports.php"
               class="nav-item<?= navActive($current, 'reports.php') ?>">
                <span class="nav-icon"><i class="fas fa-chart-bar" aria-hidden="true"></i></span>
                <span class="nav-label">Reports</span>
            </a>
        </div>

    <?php else: ?>
    <!-- ══════════ ADMIN MENU ══════════ -->
        <div class="nav-section">
            <span class="nav-section-label">Overview</span>
            <a href="<?= $dashLink ?>" class="nav-item<?= navActive($current, $dashPages) ?>">
                <span class="nav-icon"><i class="fas fa-tachometer-alt" aria-hidden="true"></i></span>
                <span class="nav-label">Dashboard</span>
            </a>
        </div>

        <div class="nav-section">
            <span class="nav-section-label">Patient Services</span>
            <a href="<?= BASE_URL ?>/pages/test_requests.php"
               class="nav-item<?= navActive($current, 'test_requests.php') ?>">
                <span class="nav-icon"><i class="fas fa-vials" aria-hidden="true"></i></span>
                <span class="nav-label">Test Requests</span>
            </a>
            <a href="<?= BASE_URL ?>/pages/appointments.php"
               class="nav-item<?= navActive($current, 'appointments.php') ?>">
                <span class="nav-icon"><i class="fas fa-calendar-check" aria-hidden="true"></i></span>
                <span class="nav-label">Appointments</span>
            </a>
        </div>

        <div class="nav-section">
            <span class="nav-section-label">Laboratory</span>
            <a href="<?= BASE_URL ?>/pages/equipment.php"
               class="nav-item<?= navActive($current, ['equipment.php','view_equipment.php']) ?>">
                <span class="nav-icon"><i class="fas fa-flask" aria-hidden="true"></i></span>
                <span class="nav-label">Equipment</span>
            </a>
            <a href="<?= BASE_URL ?>/pages/experiments.php"
               class="nav-item<?= navActive($current, ['experiments.php','view_experiment.php']) ?>">
                <span class="nav-icon"><i class="fas fa-vial" aria-hidden="true"></i></span>
                <span class="nav-label">Experiments</span>
            </a>
            <a href="<?= BASE_URL ?>/pages/lab_schedule.php"
               class="nav-item<?= navActive($current, 'lab_schedule.php') ?>">
                <span class="nav-icon"><i class="fas fa-calendar-alt" aria-hidden="true"></i></span>
                <span class="nav-label">Schedule</span>
            </a>
        </div>

        <div class="nav-section">
            <span class="nav-section-label">Analytics</span>
            <a href="<?= BASE_URL ?>/pages/reports.php"
               class="nav-item<?= navActive($current, 'reports.php') ?>">
                <span class="nav-icon"><i class="fas fa-chart-bar" aria-hidden="true"></i></span>
                <span class="nav-label">Reports</span>
            </a>
        </div>

        <div class="nav-section">
            <span class="nav-section-label">Administration</span>
            <a href="<?= BASE_URL ?>/pages/users.php"
               class="nav-item<?= navActive($current, 'users.php') ?>">
                <span class="nav-icon"><i class="fas fa-users-cog" aria-hidden="true"></i></span>
                <span class="nav-label">User Management</span>
            </a>
            <a href="<?= BASE_URL ?>/pages/audit_log.php"
               class="nav-item<?= navActive($current, 'audit_log.php') ?>">
                <span class="nav-icon"><i class="fas fa-clipboard-list" aria-hidden="true"></i></span>
                <span class="nav-label">Audit Log</span>
            </a>
        </div>

    <?php endif; ?>

    </nav>

    <!-- Sidebar Footer -->
    <div class="sidebar-footer">
        <a href="<?= $profileLink ?>"
           class="nav-item link-profile<?= navActive($current, $profilePage) ?>"
           title="My Profile">
            <span class="nav-icon"><i class="fas fa-user-circle" aria-hidden="true"></i></span>
            <span class="nav-label">My Profile</span>
        </a>
        <a href="<?= BASE_URL ?>/index.php?logout=1"
           class="nav-item link-logout"
           title="Sign Out"
           onclick="return confirm('Sign out of MedLab?')">
            <span class="nav-icon"><i class="fas fa-sign-out-alt" aria-hidden="true"></i></span>
            <span class="nav-label">Sign Out</span>
        </a>
    </div>

</aside>
