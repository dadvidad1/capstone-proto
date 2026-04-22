<?php
// api/ai_assistant.php
require_once '../includes/config.php';
require_once '../includes/ai_helper.php';
header('Content-Type: application/json');

// Check if logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$query = $_POST['query'] ?? '';
$user_lat = $_POST['lat'] ?? null;
$user_lng = $_POST['lng'] ?? null;
$selected_lang = $_POST['lang'] ?? 'auto';

if (empty($query)) {
    echo json_encode(['success' => false, 'message' => 'Empty query']);
    exit();
}

$result = get_ai_response($query, $user_lat, $user_lng, $selected_lang, $pdo);

echo json_encode([
    'success' => true,
    'response' => $result['text'],
    'intent' => $result['intent'] ?? null,
    'data' => $result['data'] ?? null
]);
?>
