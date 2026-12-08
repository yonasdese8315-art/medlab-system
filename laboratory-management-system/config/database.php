<?php
/**
 * MedLab — Database Configuration & App Constants
 * Tibebe Ghion Specialized Hospital
 */

define('DB_HOST',    'localhost');
define('DB_NAME',    'lab_db');
define('DB_USER',    'root');
define('DB_PASS',    '');
define('DB_CHARSET', 'utf8mb4');

// ── Base URL — change this if you move the project folder ──────────────────
define('BASE_URL', '/medlab-system/laboratory-management-system');

function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', DB_HOST, DB_NAME, DB_CHARSET);
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            error_log('DB Connection failed: ' . $e->getMessage());
            http_response_code(500);
            die('<p style="font-family:sans-serif;padding:2rem">Database connection failed. Please contact the administrator.</p>');
        }
    }
    return $pdo;
}
