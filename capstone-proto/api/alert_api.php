<?php
require_once '../includes/config.php';

header('Content-Type: application/json');

// Check if logged in & is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$action = $_GET['action'] ?? '';

if ($action === 'send_alert') {
    $title = trim($_POST['title'] ?? '');
    $message = trim($_POST['message'] ?? '');
    $severity = $_POST['severity'] ?? 'Info';

    if (empty($title) || empty($message)) {
        echo json_encode(['success' => false, 'message' => 'Title and message are required']);
        exit();
    }

    try {
        $stmt = $pdo->prepare("INSERT INTO alerts (title, message, severity) VALUES (?, ?, ?)");
        $stmt->execute([$title, $message, $severity]);
        echo json_encode(['success' => true, 'message' => 'Alert broadcasted successfully!']);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
} 
elseif ($action === 'delete_alert') {
    $id = $_POST['alert_id'] ?? 0;
    try {
        $stmt = $pdo->prepare("DELETE FROM alerts WHERE id = ?");
        $stmt->execute([$id]);
        echo json_encode(['success' => true, 'message' => 'Alert deleted successfully!']);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
}
else {
    echo json_encode(['success' => false, 'message' => 'Invalid action']);
}
?>