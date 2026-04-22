<?php
// config.php - Database Configuration and Security Settings

define('DB_HOST', 'localhost');
define('DB_NAME', 'safepath_db');
define('DB_USER', 'root');
define('DB_PASS', '');

// Security Headers
header("X-Content-Type-Options: nosniff");
header("X-Frame-Options: DENY");
header("X-XSS-Protection: 1; mode=block");

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS);
    // Set PDO error mode to exception
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // Default fetch mode to associative array
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    // Disable emulated prepared statements
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);

    // Auto-delete alerts older than 24 hours
    $pdo->exec("DELETE FROM alerts WHERE created_at < DATE_SUB(NOW(), INTERVAL 24 HOUR)");
} catch (PDOException $e) {
    // In production, don't show the error message. Log it instead.
    die("Database Connection Error: " . $e->getMessage());
}

// Start Session with secure settings
if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_httponly' => true,
        'cookie_secure' => isset($_SERVER['HTTPS']), // Only send cookies over HTTPS if available
        'use_strict_mode' => true,
    ]);
}

// Populate profile photo in session when missing
if (isset($_SESSION['user_id']) && empty($_SESSION['profile_photo'])) {
    try {
        $stmt = $pdo->prepare("SELECT profile_photo FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $result = $stmt->fetch();
        if ($result && !empty($result['profile_photo'])) {
            $_SESSION['profile_photo'] = $result['profile_photo'];
        }
    } catch (PDOException $e) {
        // silently ignore session refresh failure
    }
}

// CSRF Protection helper
function generate_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf_token($token) {
    if (isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token)) {
        return true;
    }
    return false;
}
?>
