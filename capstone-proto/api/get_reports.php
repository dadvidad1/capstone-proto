<?php
// api/get_reports.php
require_once '../includes/config.php';
header('Content-Type: application/json');

try {
    $stmt = $pdo->query("SELECT r.*, u.username FROM reports r LEFT JOIN users u ON r.user_id = u.id WHERE r.status != 'fake' ORDER BY r.created_at DESC");
    $reports = $stmt->fetchAll();
    echo json_encode(['success' => true, 'data' => $reports]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
