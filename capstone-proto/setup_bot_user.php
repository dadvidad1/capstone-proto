<?php
require_once 'includes/config.php';

try {
    // Check if SafePath AI user exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = 'safepath_ai'");
    $stmt->execute();
    $bot = $stmt->fetch();

    if (!$bot) {
        // Create SafePath AI user
        $stmt = $pdo->prepare("INSERT INTO users (username, password, full_name, email, role, status) VALUES ('safepath_ai', 'no-password', 'SafePath AI', 'ai@safepath.com', 'responder', 'active')");
        $stmt->execute();
        echo "SafePath AI user created successfully.\n";
    } else {
        echo "SafePath AI user already exists (ID: " . $bot['id'] . ").\n";
    }
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
