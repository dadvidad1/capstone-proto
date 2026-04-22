<?php
// api/get_evacuation_centers.php
require_once '../includes/config.php';
header('Content-Type: application/json');

try {
    $stmt = $pdo->query("SELECT * FROM evacuation_centers WHERE status = 'open'");
    $centers = $stmt->fetchAll();
    echo json_encode(['success' => true, 'data' => $centers]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
