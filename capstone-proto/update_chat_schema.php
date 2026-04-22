<?php
require_once 'includes/config.php';
try {
    // 1. Update group_members for nicknames and pinning
    $pdo->exec("ALTER TABLE group_members 
                ADD COLUMN nickname VARCHAR(100) DEFAULT NULL,
                ADD COLUMN is_pinned TINYINT(1) DEFAULT 0");

    // 2. Update group_messages for different message types and photos
    $pdo->exec("ALTER TABLE group_messages 
                ADD COLUMN message_type ENUM('text', 'image', 'evac', 'hotline') DEFAULT 'text',
                ADD COLUMN attachment_path VARCHAR(255) DEFAULT NULL,
                ADD COLUMN ref_id INT DEFAULT NULL");

    // 3. Add last_activity to chat_groups for "bumping" (ordering by most recent message)
    $pdo->exec("ALTER TABLE chat_groups ADD COLUMN last_activity TIMESTAMP DEFAULT CURRENT_TIMESTAMP");

    echo "Database schema updated for advanced chat features.";
} catch (PDOException $e) {
    echo "Error updating schema: " . $e->getMessage();
}
?>