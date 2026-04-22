<?php
require_once 'includes/config.php';
try {
    // 1. Add profile_photo to users
    $pdo->exec("ALTER TABLE users ADD COLUMN profile_photo VARCHAR(255) DEFAULT NULL");
    
    // 2. Add columns to group_messages for message actions
    $pdo->exec("ALTER TABLE group_messages ADD COLUMN is_pinned TINYINT(1) DEFAULT 0");
    $pdo->exec("ALTER TABLE group_messages ADD COLUMN is_edited TINYINT(1) DEFAULT 0");
    $pdo->exec("ALTER TABLE group_messages ADD COLUMN is_deleted TINYINT(1) DEFAULT 0");
    
    // 3. Ensure last_activity exists in chat_groups (from previous versions)
    // Check if column exists first to be safe, but we'll just try to add it if it doesn't
    try {
        $pdo->exec("ALTER TABLE chat_groups ADD COLUMN last_activity TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP");
    } catch (Exception $e) {}

    echo "Database schema updated successfully for new chat features.";
} catch (PDOException $e) {
    echo "Error updating schema: " . $e->getMessage();
}
?>