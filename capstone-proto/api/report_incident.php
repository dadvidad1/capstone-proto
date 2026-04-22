<?php
// api/report_incident.php - Updated with better error reporting
require_once '../includes/config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit();
}

// 1. Check Login
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access. Please login again.']);
    exit();
}

// 2. Verify CSRF Token
if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
    echo json_encode(['success' => false, 'message' => 'Security token mismatch. Refresh the page.']);
    exit();
}

// 3. Sanitize and Get Inputs
$type = $_POST['type'] ?? '';
$address = $_POST['address'] ?? '';
$description = $_POST['description'] ?? '';
$severity = $_POST['severity'] ?? 'Low';
$lat = $_POST['latitude'] ?? '';
$lng = $_POST['longitude'] ?? '';
$user_id = $_SESSION['user_id'];

// Validation Debugging
if (empty($type) || empty($description) || empty($lat) || empty($lng)) {
    $missing = [];
    if(empty($type)) $missing[] = 'Type';
    if(empty($description)) $missing[] = 'Description';
    if(empty($lat)) $missing[] = 'Latitude';
    if(empty($lng)) $missing[] = 'Longitude';
    
    echo json_encode([
        'success' => false, 
        'message' => 'Please set the location on the map and fill all fields.',
        'debug' => 'Missing fields: ' . implode(', ', $missing)
    ]);
    exit();
}

// 4. Handle Image Upload
$image_path = null;
if (isset($_FILES['incident_image']) && $_FILES['incident_image']['error'] === UPLOAD_ERR_OK) {
    $upload_dir = '../assets/uploads/incidents/';
    
    // Create directory if not exists
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }

    $file_ext = strtolower(pathinfo($_FILES['incident_image']['name'], PATHINFO_EXTENSION));
    $allowed_extensions = ['jpg', 'jpeg', 'png', 'webp'];

    if (in_array($file_ext, $allowed_extensions)) {
        $file_name = uniqid('INC_') . '.' . $file_ext;
        $target_file = $upload_dir . $file_name;

        if (move_uploaded_file($_FILES['incident_image']['tmp_name'], $target_file)) {
            $image_path = 'assets/uploads/incidents/' . $file_name;
        }
    }
}

try {
    $sql = "INSERT INTO reports (user_id, type, description, address, latitude, longitude, severity, image_path, status) 
            VALUES (:user_id, :type, :description, :address, :lat, :lng, :severity, :image_path, 'pending')";
    
    $stmt = $pdo->prepare($sql);
    $result = $stmt->execute([
        ':user_id' => $user_id,
        ':type' => $type,
        ':description' => $description,
        ':address' => $address,
        ':lat' => $lat,
        ':lng' => $lng,
        ':severity' => $severity,
        ':image_path' => $image_path
    ]);
    
    if ($result) {
        echo json_encode(['success' => true, 'message' => 'Incident reported successfully.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to save report to database.']);
    }
} catch (PDOException $e) {
    echo json_encode([
        'success' => false, 
        'message' => 'Database error occurred.',
        'error_detail' => $e->getMessage()
    ]);
}
?>
