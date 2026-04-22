<?php
require_once '../includes/config.php';

// Check if logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$action = $_GET['action'] ?? '';

if ($action === 'get_user') {
    if ($_SESSION['role'] !== 'admin') {
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit();
    }
    $id = $_GET['id'] ?? 0;
    $stmt = $pdo->prepare("SELECT id, username, full_name, email, phone, role, status FROM users WHERE id = ?");
    $stmt->execute([$id]);
    $user = $stmt->fetch();
    
    if ($user) {
        echo json_encode(['success' => true, 'user' => $user]);
    } else {
        echo json_encode(['success' => false, 'message' => 'User not found']);
    }
} 

elseif ($action === 'update_user') {
    if ($_SESSION['role'] !== 'admin') {
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit();
    }
    $id = $_POST['id'] ?? 0;
    $full_name = $_POST['full_name'] ?? '';
    $email = $_POST['email'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $role = $_POST['role'] ?? 'user';
    $status = $_POST['status'] ?? 'active';

    // Basic validation
    if (empty($full_name) || empty($email)) {
        echo json_encode(['success' => false, 'message' => 'Full name and email are required']);
        exit();
    }

    $stmt = $pdo->prepare("UPDATE users SET full_name = ?, email = ?, phone = ?, role = ?, status = ? WHERE id = ?");
    $result = $stmt->execute([$full_name, $email, $phone, $role, $status, $id]);

    if ($result) {
        echo json_encode(['success' => true, 'message' => 'User updated successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to update user']);
    }
} 

elseif ($action === 'update_profile') {
    $user_id = $_SESSION['user_id'];
    $full_name = $_POST['full_name'] ?? '';
    $email = $_POST['email'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $password = $_POST['password'] ?? '';
    
    if (empty($full_name) || empty($email)) {
        echo json_encode(['success' => false, 'message' => 'Full name and email are required']);
        exit();
    }

    // Update basic info
    $stmt = $pdo->prepare("UPDATE users SET full_name = ?, email = ?, phone = ? WHERE id = ?");
    $result = $stmt->execute([$full_name, $email, $phone, $user_id]);

    // Update password if provided
    if (!empty($password)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $stmt_pass = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt_pass->execute([$hashed_password, $user_id]);
    }

    // Handle profile photo upload
    if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] == 0) {
        $upload_dir = '../uploads/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
        
        $filename = time() . '_' . $user_id . '_' . basename($_FILES['profile_photo']['name']);
        $target_file = $upload_dir . $filename;
        
        // Validate file type
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        if (in_array($_FILES['profile_photo']['type'], $allowed_types) && move_uploaded_file($_FILES['profile_photo']['tmp_name'], $target_file)) {
            $path = 'uploads/' . $filename;
            $stmt_photo = $pdo->prepare("UPDATE users SET profile_photo = ? WHERE id = ?");
            $stmt_photo->execute([$path, $user_id]);
            $_SESSION['profile_photo'] = $path;
        }
    }

    if ($result) {
        echo json_encode(['success' => true, 'message' => 'Profile updated successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to update profile']);
    }
}

elseif ($action === 'update_profile_photo') {
    $user_id = $_SESSION['user_id'];
    
    if (isset($_FILES['photo'])) {
        $upload_dir = '../uploads/profiles/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
        
        $filename = time() . '_' . $user_id . '_' . basename($_FILES['photo']['name']);
        if (move_uploaded_file($_FILES['photo']['tmp_name'], $upload_dir . $filename)) {
            $path = 'uploads/profiles/' . $filename;
            $stmt = $pdo->prepare("UPDATE users SET profile_photo = ? WHERE id = ?");
            $stmt->execute([$path, $user_id]);
            echo json_encode(['success' => true, 'photo' => $path]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to upload photo']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'No photo provided']);
    }
}

elseif ($action === 'delete_user') {
    if ($_SESSION['role'] !== 'admin') {
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit();
    }
    $id = $_POST['id'] ?? 0;

    // Don't allow deleting self
    if ($id == $_SESSION['user_id']) {
        echo json_encode(['success' => false, 'message' => 'You cannot delete your own account']);
        exit();
    }

    // Check if user is admin - usually system should have at least one admin
    $stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
    $stmt->execute([$id]);
    $user = $stmt->fetch();
    
    if ($user && $user['role'] === 'admin') {
        echo json_encode(['success' => false, 'message' => 'Cannot delete admin users for safety reasons']);
        exit();
    }

    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
    $result = $stmt->execute([$id]);

    if ($result) {
        echo json_encode(['success' => true, 'message' => 'User deleted successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to delete user']);
    }
}
?>