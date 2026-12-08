<?php
/**
 * One-time cleanup: removes "ghost" Patient users who have a users row
 * but no matching patients row (left over from previous failed registrations).
 * 
 * Run once via browser: http://localhost/med-system/laboratory-management-system/_cleanup_ghosts.php
 * Then DELETE this file.
 */
require_once __DIR__ . '/config/database.php';

$db = getDB();

// Find Patient users with no patients record
$stmt = $db->query("
    SELECT u.id, u.username, u.full_name, u.created_at
    FROM users u
    LEFT JOIN patients p ON p.user_id = u.id
    WHERE u.role = 'Patient' AND p.id IS NULL
");
$ghosts = $stmt->fetchAll();

if (empty($ghosts)) {
    echo "<p style='font-family:sans-serif;color:green'>✓ No ghost users found. Database is clean.</p>";
} else {
    echo "<p style='font-family:sans-serif'>Found " . count($ghosts) . " ghost Patient user(s) with no patient profile:</p>";
    echo "<ul style='font-family:monospace'>";
    foreach ($ghosts as $g) {
        echo "<li>ID {$g['id']} — {$g['username']} ({$g['full_name']}) created {$g['created_at']}</li>";
    }
    echo "</ul>";

    if (isset($_GET['confirm'])) {
        $ids = array_column($ghosts, 'id');
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $del = $db->prepare("DELETE FROM users WHERE id IN ($placeholders)");
        $del->execute($ids);
        echo "<p style='font-family:sans-serif;color:green'>✓ Deleted " . count($ids) . " ghost user(s). You can now register with those usernames again.</p>";
    } else {
        echo "<p style='font-family:sans-serif'><a href='?confirm=1' style='color:red'>Click here to delete these ghost users</a> so their usernames become available again.</p>";
    }
}

echo "<p style='font-family:sans-serif;color:#888;font-size:.85rem'>⚠ Delete this file after use: <code>_cleanup_ghosts.php</code></p>";
