<?php
require_once 'includes/config.php';

try {
    // Check if admin user exists
    $stmt = $pdo->query("SELECT id FROM users WHERE role = 'admin' LIMIT 1");
    $admin_user = $stmt->fetch();

    if (!$admin_user) {
        die("Admin user not found. Please ensure an admin user exists in the 'users' table.");
    }

    $admin_user_id = $admin_user['id'];

    // Create a sample chat group if it doesn't exist
    $stmt = $pdo->prepare("SELECT id FROM chat_groups WHERE name = 'General Chat' LIMIT 1");
    $stmt->execute();
    $existing_group = $stmt->fetch();

    if (!$existing_group) {
        $pdo->beginTransaction();

        // Insert chat group
        $stmt = $pdo->prepare("INSERT INTO chat_groups (name, created_by) VALUES (?, ?)");
        $stmt->execute(['General Chat', $admin_user_id]);
        $group_id = $pdo->lastInsertId();

        // Add admin user to the group
        $stmt = $pdo->prepare("INSERT INTO group_members (group_id, user_id, role) VALUES (?, ?, 'admin')");
        $stmt->execute([$group_id, $admin_user_id]);

        $pdo->commit();
        echo "Sample chat group 'General Chat' created and admin user added.";
    } else {
        echo "Sample chat group 'General Chat' already exists.";
    }

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>