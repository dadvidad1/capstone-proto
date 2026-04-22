<?php
require_once 'includes/config.php';
try {
    // Add is_private column to chat_groups
    $pdo->exec("ALTER TABLE chat_groups ADD COLUMN is_private TINYINT(1) DEFAULT 0");
    
    echo "Database schema updated for Private Chat feature.";
} catch (PDOException $e) {
    echo "Error updating schema: " . $e->getMessage();
}
?>