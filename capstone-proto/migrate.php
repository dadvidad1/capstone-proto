<?php
require_once 'includes/config.php';
try {
    // Check and add 'address' if not exists
    $stmt = $pdo->query("SHOW COLUMNS FROM reports LIKE 'address'");
    if (!$stmt->fetch()) {
        $pdo->exec("ALTER TABLE reports ADD COLUMN address TEXT AFTER description;");
        echo "Success: 'address' column added.<br>";
    }

    // Check and add 'image_path' if not exists
    $stmt = $pdo->query("SHOW COLUMNS FROM reports LIKE 'image_path'");
    if (!$stmt->fetch()) {
        $pdo->exec("ALTER TABLE reports ADD COLUMN image_path VARCHAR(255) AFTER severity;");
        echo "Success: 'image_path' column added.<br>";
    }

    echo "Database sync completed.";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
