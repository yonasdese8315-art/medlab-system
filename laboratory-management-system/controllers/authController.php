<?php
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/AuditLog.php';

class AuthController {
    private User     $model;
    private AuditLog $audit;

    public function __construct() {
        $this->model = new User();
        $this->audit = new AuditLog();
    }

    public function login(string $username, string $password): array {
        if (empty(trim($username)) || empty($password)) {
            return ['success' => false, 'error' => 'Username/email and password are required.'];
        }

        $user = $this->model->findByUsernameOrEmail(trim($username));
        if (!$user) {
            return ['success' => false, 'error' => 'Invalid username/email or password.'];
        }

        // Support both bcrypt hashes and legacy plain-text passwords (migration path)
        $hash = $user['password_hash'];
        $valid = password_verify($password, $hash)
            || (!str_starts_with($hash, '$2') && $hash === $password);

        if (!$valid) {
            return ['success' => false, 'error' => 'Invalid username/email or password.'];
        }

        // Auto-upgrade plain-text password to bcrypt on successful login
        if (!str_starts_with($hash, '$2')) {
            $this->model->updatePassword($user['id'], password_hash($password, PASSWORD_BCRYPT));
        }

        session_regenerate_id(true);

        // Normalize role — unknown roles default to Patient
        $roleMap = ['admin'=>'Admin','researcher'=>'Researcher','technician'=>'Technician','patient'=>'Patient','doctor'=>'Doctor'];
        $role    = $roleMap[strtolower($user['role'])] ?? $user['role'];
        if (!in_array($role, ['Admin','Researcher','Technician','Doctor'], true)) {
            $role = 'Patient';
        }

        $_SESSION['user_id']   = $user['id'];
        $_SESSION['user_name'] = $user['full_name'];
        $_SESSION['user_role'] = $role;

        // Audit log
        $this->audit->log('login', 'users', $user['id'], $user['full_name'] . ' logged in');

        return ['success' => true, 'role' => $user['role']];
    }

    public function logout(): void {
        if (!empty($_SESSION['user_id'])) {
            $this->audit->log('logout', 'users', $_SESSION['user_id'], ($_SESSION['user_name'] ?? '') . ' logged out');
        }
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }

    public function isLoggedIn(): bool {
        return !empty($_SESSION['user_id']);
    }

    public function requireLogin(): void {
        if (!$this->isLoggedIn()) {
            header('Location: ' . BASE_URL . '/index.php');
            exit;
        }
    }

    public function requireRole(string ...$roles): void {
        $this->requireLogin();

        $stored  = $_SESSION['user_role'] ?? '';
        $roleMap = ['admin'=>'Admin','researcher'=>'Researcher','technician'=>'Technician','patient'=>'Patient','doctor'=>'Doctor'];

        // Normalize known roles
        $normalized = $roleMap[strtolower($stored)] ?? $stored;

        // Any role that is NOT Admin/Researcher/Technician/Doctor is treated as Patient
        if (!in_array($normalized, ['Admin','Researcher','Technician','Doctor'], true)) {
            $normalized = 'Patient';
        }

        // Update session if changed
        if ($normalized !== $stored) {
            $_SESSION['user_role'] = $normalized;
            $stored = $normalized;
        }

        if (!in_array($stored, $roles, true)) {
            $_SESSION['_access_error'] = 'You do not have permission to access that page.';
            $this->redirectToDashboard();
        }
    }

    public function redirectToDashboard(): void {
        $role    = $_SESSION['user_role'] ?? '';
        $roleMap = ['admin'=>'Admin','researcher'=>'Researcher','technician'=>'Technician','patient'=>'Patient','doctor'=>'Doctor'];
        $role    = $roleMap[strtolower($role)] ?? $role;

        // Any unknown role → treat as Patient
        if (!in_array($role, ['Admin','Researcher','Technician','Doctor'], true)) {
            $role = 'Patient';
            $_SESSION['user_role'] = 'Patient';
        }

        if ($role === 'Researcher') {
            header('Location: ' . BASE_URL . '/pages/researcher_dashboard.php');
        } elseif ($role === 'Technician') {
            header('Location: ' . BASE_URL . '/pages/technician_dashboard.php');
        } elseif ($role === 'Doctor') {
            header('Location: ' . BASE_URL . '/pages/doctor_dashboard.php');
        } elseif ($role === 'Patient') {
            header('Location: ' . BASE_URL . '/pages/patient_dashboard.php');
        } else {
            header('Location: ' . BASE_URL . '/pages/dashboard.php');
        }
        exit;
    }
}
