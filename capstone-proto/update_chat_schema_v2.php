<?php
require_once 'includes/config.php';
try {
    // 1. Add group_photo to chat_groups
    $pdo->exec("ALTER TABLE chat_groups ADD COLUMN group_photo VARCHAR(255) DEFAULT NULL");
    echo "Database schema updated: Added group_photo column.";
} catch (PDOException $e) {
    echo "Error updating schema: " . $e->getMessage();
}
?>