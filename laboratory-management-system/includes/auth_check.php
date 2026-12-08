<?php
/**
 * Shared session bootstrap — include at the top of every page.
 * Starts the session (if not already started) and provides
 * a lightweight CSRF token helper.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../controllers/authController.php';

// ---- CSRF helpers ----

/**
 * Return (and lazily create) the session CSRF token.
 */
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Render a hidden CSRF input field.
 */
function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

/**
 * Verify the CSRF token from a POST request.
 * Terminates with 403 on failure.
 */
function csrf_verify(): void {
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals(csrf_token(), $token)) {
        http_response_code(403);
        die('<p style="font-family:sans-serif;padding:2rem">Invalid or missing security token. Please go back and try again.</p>');
    }
}
