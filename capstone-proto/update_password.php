<?php
$pdo = new PDO("mysql:host=localhost;dbname=safepath_db;charset=utf8mb4", "root", "");
$hash = password_hash('admin123', PASSWORD_DEFAULT);
$stmt = $pdo->prepare("UPDATE users SET password = ? WHERE username = 'admin'");
$stmt->execute([$hash]);
echo "Password updated for admin user. Hash: $hash";
?>