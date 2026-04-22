<?php
require_once '../includes/config.php';
require_once '../includes/ai_helper.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$user_id = $_SESSION['user_id'];
$is_admin_system = ($_SESSION['role'] === 'admin');
$action = $_GET['action'] ?? '';

// Ensure bot user exists
try {
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = 'safepath_ai' LIMIT 1");
    $stmt->execute();
    $bot = $stmt->fetch();
    if (!$bot) {
        $pdo->prepare("INSERT IGNORE INTO users (username, password, full_name, email, role, status) 
                       VALUES ('safepath_ai', 'no-password', 'SafePath AI', 'ai@safepath.com', 'responder', 'active')")->execute();
        $bot_id = $pdo->lastInsertId();
    } else {
        $bot_id = $bot['id'];
    }
    define('BOT_USER_ID', $bot_id);
} catch (PDOException $e) {
    define('BOT_USER_ID', 0);
}

// Helper to check group role
function getGroupRole($pdo, $group_id, $user_id) {
    $stmt = $pdo->prepare("SELECT role FROM group_members WHERE group_id = ? AND user_id = ?");
    $stmt->execute([$group_id, $user_id]);
    $res = $stmt->fetch();
    return $res ? $res['role'] : null;
}

switch ($action) {
    case 'get_groups':
        // Get all groups with pinning and last activity
        // For private chats, we need the other user's info
        $stmt = $pdo->prepare("SELECT cg.*, gm.role as user_role, gm.is_pinned,
                              (SELECT u2.username FROM group_members gm2 JOIN users u2 ON gm2.user_id = u2.id WHERE gm2.group_id = cg.id AND gm2.user_id != ? LIMIT 1) as other_user_name,
                              (SELECT u2.profile_photo FROM group_members gm2 JOIN users u2 ON gm2.user_id = u2.id WHERE gm2.group_id = cg.id AND gm2.user_id != ? LIMIT 1) as other_user_photo
                              FROM chat_groups cg 
                              JOIN group_members gm ON cg.id = gm.group_id 
                              WHERE gm.user_id = ? 
                              ORDER BY gm.is_pinned DESC, cg.last_activity DESC");
        $stmt->execute([$user_id, $user_id, $user_id]);
        $groups = $stmt->fetchAll();
        echo json_encode(['success' => true, 'groups' => $groups]);
        break;

    case 'start_private_chat':
        $target_user_id = $_POST['target_user_id'];
        
        // Check if a private chat already exists between these two
        $stmt = $pdo->prepare("SELECT cg.id FROM chat_groups cg 
                              JOIN group_members gm1 ON cg.id = gm1.group_id 
                              JOIN group_members gm2 ON cg.id = gm2.group_id 
                              WHERE cg.is_private = 1 
                              AND gm1.user_id = ? AND gm2.user_id = ?");
        $stmt->execute([$user_id, $target_user_id]);
        $existing = $stmt->fetch();
        
        if ($existing) {
            echo json_encode(['success' => true, 'group_id' => $existing['id']]);
            break;
        }

        try {
            $pdo->beginTransaction();
            // Create a new private group
            $stmt = $pdo->prepare("INSERT INTO chat_groups (name, created_by, is_private) VALUES ('Private Chat', ?, 1)");
            $stmt->execute([$user_id]);
            $group_id = $pdo->lastInsertId();

            // Add both users
            $stmt = $pdo->prepare("INSERT INTO group_members (group_id, user_id, role) VALUES (?, ?, 'admin')");
            $stmt->execute([$group_id, $user_id]);
            $stmt->execute([$group_id, $target_user_id]);

            $pdo->commit();
            echo json_encode(['success' => true, 'group_id' => $group_id]);
        } catch (Exception $e) {
            $pdo->rollBack();
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        break;

    case 'get_users_list':
        $stmt = $pdo->prepare("SELECT id, username, full_name, profile_photo FROM users WHERE id != ?");
        $stmt->execute([$user_id]);
        echo json_encode(['success' => true, 'users' => $stmt->fetchAll()]);
        break;

    case 'create_group':
        $name = $_POST['name'] ?? '';
        if (empty($name)) {
            echo json_encode(['success' => false, 'message' => 'Group name is required']);
            break;
        }

        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("INSERT INTO chat_groups (name, created_by) VALUES (?, ?)");
            $stmt->execute([$name, $user_id]);
            $group_id = $pdo->lastInsertId();

            $stmt = $pdo->prepare("INSERT INTO group_members (group_id, user_id, role) VALUES (?, ?, 'admin')");
            $stmt->execute([$group_id, $user_id]);

            $pdo->commit();
            echo json_encode(['success' => true, 'group_id' => $group_id]);
        } catch (Exception $e) {
            $pdo->rollBack();
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        break;

    case 'get_messages':
        $group_id = $_GET['group_id'] ?? 0;
        $stmt = $pdo->prepare("SELECT gm.*, u.username, u.full_name, u.profile_photo, mb.role as group_role, mb.nickname 
                              FROM group_messages gm 
                              JOIN users u ON gm.user_id = u.id 
                              LEFT JOIN group_members mb ON gm.group_id = mb.group_id AND gm.user_id = mb.user_id
                              WHERE gm.group_id = ? 
                              ORDER BY gm.created_at ASC");
        $stmt->execute([$group_id]);
        $messages = $stmt->fetchAll();
        
        // Enrich evac/hotline data
        foreach ($messages as &$m) {
            if ($m['message_type'] === 'evac') {
                $st = $pdo->prepare("SELECT name, address, latitude, longitude FROM evacuation_centers WHERE id = ?");
                $st->execute([$m['ref_id']]);
                $m['ref_data'] = $st->fetch();
            } else if ($m['message_type'] === 'hotline') {
                $st = $pdo->prepare("SELECT name, number FROM hotlines WHERE id = ?");
                $st->execute([$m['ref_id']]);
                $m['ref_data'] = $st->fetch();
            }
        }
        
        echo json_encode(['success' => true, 'messages' => $messages]);
        break;

    case 'send_message':
        $group_id = $_POST['group_id'];
        $message = $_POST['message'] ?? '';
        $message_type = $_POST['message_type'] ?? 'text';
        $ref_id = $_POST['ref_id'] ?? null;
        $user_lat = $_POST['lat'] ?? null;
        $user_lng = $_POST['lng'] ?? null;

        // Check if user is muted
        $stmt = $pdo->prepare("SELECT is_muted FROM group_members WHERE group_id = ? AND user_id = ?");
        $stmt->execute([$group_id, $user_id]);
        $member_info = $stmt->fetch();

        if ($member_info && $member_info['is_muted'] == 1) {
            echo json_encode(['success' => false, 'message' => 'You are muted in this group and cannot send messages.']);
            break;
        }

        $attachment_path = null;
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] == UPLOAD_ERR_OK) {
            $upload_dir = '../uploads/chat/';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
            $file_ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
            $file_name = uniqid('chat_') . '.' . $file_ext;
            $target_file = $upload_dir . $file_name;
            if (move_uploaded_file($_FILES['photo']['tmp_name'], $target_file)) {
                $attachment_path = 'uploads/chat/' . $file_name; // Path to be saved in DB
                $message_type = 'image';
            }
        }

        $stmt = $pdo->prepare("INSERT INTO group_messages (group_id, user_id, message, message_type, ref_id, attachment_path) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$group_id, $user_id, $message, $message_type, $ref_id, $attachment_path]);

        // Check for AI mention
        $bot_name = "@SafePath AI";
        $alt_bot_name = "@chatbot";
        $message_lower = strtolower($message);
        
        if (BOT_USER_ID > 0 && (strpos($message_lower, strtolower($bot_name)) !== false || strpos($message_lower, strtolower($alt_bot_name)) !== false)) {
            // Remove the bot mention from the query
            $query = str_ireplace([$bot_name, $alt_bot_name], '', $message);
            $query = trim($query);
            
            if (!empty($query)) {
                // Get AI response
                // Using 'auto' for language detection
                $ai_res = get_ai_response($query, $user_lat, $user_lng, 'auto', $pdo);
                $ai_message = $ai_res['text'];
                $intent = $ai_res['intent'] ?? null;
                $ai_data = $ai_res['data'] ?? null;
                
                if ($ai_message) {
                    // Insert AI text response
                    $stmt = $pdo->prepare("INSERT INTO group_messages (group_id, user_id, message, message_type) VALUES (?, ?, ?, 'text')");
                    $stmt->execute([$group_id, BOT_USER_ID, $ai_message]);

                    // If intent is navigation and we have an evac center ID, send the evac center card too
                    if ($intent === 'navigation' && isset($ai_data['id'])) {
                        $stmt = $pdo->prepare("INSERT INTO group_messages (group_id, user_id, message, message_type, ref_id) VALUES (?, ?, ?, 'evac', ?)");
                        $stmt->execute([$group_id, BOT_USER_ID, "Here is the nearest evacuation center I found:", $ai_data['id']]);
                    }
                }
            }
        }

        // Update group last activity
        $stmt = $pdo->prepare("UPDATE chat_groups SET last_activity = NOW() WHERE id = ?");
        $stmt->execute([$group_id]);

        echo json_encode(['success' => true]);
        break;

    case 'update_group_name':
        $group_id = $_POST['group_id'];
        $name = trim($_POST['name']);
        if (getGroupRole($pdo, $group_id, $user_id) !== 'admin' && !$is_admin_system) {
            echo json_encode(['success' => false, 'message' => 'No permission']);
            break;
        }
        $stmt = $pdo->prepare("UPDATE chat_groups SET name = ? WHERE id = ?");
        $stmt->execute([$name, $group_id]);
        echo json_encode(['success' => true]);
        break;

    case 'toggle_pin':
        $group_id = $_POST['group_id'];
        $stmt = $pdo->prepare("UPDATE group_members SET is_pinned = 1 - is_pinned WHERE group_id = ? AND user_id = ?");
        $stmt->execute([$group_id, $user_id]);
        echo json_encode(['success' => true]);
        break;

    case 'set_nickname':
        $group_id = $_POST['group_id'];
        $target_user_id = $_POST['target_user_id'];
        $nickname = trim($_POST['nickname']);
        if (getGroupRole($pdo, $group_id, $user_id) !== 'admin' && !$is_admin_system && $user_id != $target_user_id) {
            echo json_encode(['success' => false, 'message' => 'No permission']);
            break;
        }
        $stmt = $pdo->prepare("UPDATE group_members SET nickname = ? WHERE group_id = ? AND user_id = ?");
        $stmt->execute([$nickname ?: null, $group_id, $target_user_id]);
        echo json_encode(['success' => true]);
        break;

    case 'get_members':
        $group_id = $_GET['group_id'];
        $fetch_pending = isset($_GET['fetch_pending']) && $_GET['fetch_pending'] === 'true';
        $status_filter = $fetch_pending ? "gm.status = 'pending'" : "gm.status = 'approved'";

        $stmt = $pdo->prepare("SELECT u.id, u.username, u.full_name, u.profile_photo, gm.role, gm.nickname, gm.status 
                              FROM group_members gm 
                              JOIN users u ON gm.user_id = u.id 
                              WHERE gm.group_id = ? AND " . $status_filter);
        $stmt->execute([$group_id]);
        echo json_encode(['success' => true, 'members' => $stmt->fetchAll()]);
        break;

    case 'kick_member':
        $group_id = $_POST['group_id'];
        $target_user_id = $_POST['target_user_id'];
        if (getGroupRole($pdo, $group_id, $user_id) !== 'admin' && !$is_admin_system) {
            echo json_encode(['success' => false, 'message' => 'No permission']);
            break;
        }
        $stmt = $pdo->prepare("DELETE FROM group_members WHERE group_id = ? AND user_id = ?");
        $stmt->execute([$group_id, $target_user_id]);
        echo json_encode(['success' => true]);
        break;

    case 'get_available_users':
        $group_id = $_GET['group_id'];
        $stmt = $pdo->prepare("SELECT id, username, full_name FROM users WHERE id NOT IN (SELECT user_id FROM group_members WHERE group_id = ?)");
        $stmt->execute([$group_id]);
        echo json_encode(['success' => true, 'users' => $stmt->fetchAll()]);
        break;

    case 'add_member':
        $group_id = $_POST['group_id'];
        $target_user_id = $_POST['target_user_id'];
        $role = ($_POST['role'] ?? 'member');
        
        $stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
        $stmt->execute([$target_user_id]);
        $u = $stmt->fetch();
        if ($u && $u['role'] === 'admin') $role = 'admin';

        $stmt = $pdo->prepare("INSERT IGNORE INTO group_members (group_id, user_id, role, status) VALUES (?, ?, ?, 'pending')");
        $stmt->execute([$group_id, $target_user_id, $role]);
        echo json_encode(['success' => true]);
        break;

    case 'join_group':
        $group_id = $_POST['group_id'] ?? 0;
        $role = $is_admin_system ? 'admin' : 'member';
        $status = 'pending'; // Default to pending for new joins
        $stmt = $pdo->prepare("INSERT IGNORE INTO group_members (group_id, user_id, role, status) VALUES (?, ?, ?, ?)");
        $stmt->execute([$group_id, $user_id, $role, $status]);
        if ($is_admin_system) {
            $stmt = $pdo->prepare("UPDATE group_members SET role = 'admin', status = 'approved' WHERE group_id = ? AND user_id = ?");
            $stmt->execute([$group_id, $user_id]);
        }
        echo json_encode(['success' => true]);
        break;



    case 'get_shareables':
        $evacs = $pdo->query("SELECT id, name FROM evacuation_centers WHERE status != 'closed'")->fetchAll();
        $hotlines = $pdo->query("SELECT id, name FROM hotlines")->fetchAll();
        echo json_encode(['success' => true, 'evacs' => $evacs, 'hotlines' => $hotlines]);
        break;

    case 'update_group_photo':
        $group_id = $_POST['group_id'];
        if (getGroupRole($pdo, $group_id, $user_id) !== 'admin' && !$is_admin_system) {
            echo json_encode(['success' => false, 'message' => 'No permission']);
            break;
        }
        if (isset($_FILES['photo'])) {
            $upload_dir = '../uploads/chat/groups/';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
            $filename = time() . '_' . basename($_FILES['photo']['name']);
            if (move_uploaded_file($_FILES['photo']['tmp_name'], $upload_dir . $filename)) {
                $path = 'uploads/chat/groups/' . $filename;
                $stmt = $pdo->prepare("UPDATE chat_groups SET group_photo = ? WHERE id = ?");
                $stmt->execute([$path, $group_id]);
                echo json_encode(['success' => true, 'photo' => $path]);
            }
        }
        break;

    case 'pin_message':
        $msg_id = $_POST['message_id'];
        $group_id = $_POST['group_id'];
        if (getGroupRole($pdo, $group_id, $user_id) !== 'admin' && !$is_admin_system) {
            echo json_encode(['success' => false, 'message' => 'No permission']);
            break;
        }
        // Toggle pin for this message and unpin others in the group (usually one pinned message per group)
        $pdo->prepare("UPDATE group_messages SET is_pinned = 0 WHERE group_id = ?")->execute([$group_id]);
        $stmt = $pdo->prepare("UPDATE group_messages SET is_pinned = 1 WHERE id = ?");
        $stmt->execute([$msg_id]);
        echo json_encode(['success' => true]);
        break;

    case 'unpin_message':
        $group_id = $_POST['group_id'];
        if (getGroupRole($pdo, $group_id, $user_id) !== 'admin' && !$is_admin_system) {
            echo json_encode(['success' => false, 'message' => 'No permission']);
            break;
        }
        $pdo->prepare("UPDATE group_messages SET is_pinned = 0 WHERE group_id = ?")->execute([$group_id]);
        echo json_encode(['success' => true]);
        break;

    case 'bump_group':
        $group_id = $_POST['group_id'];
        $stmt = $pdo->prepare("UPDATE chat_groups SET last_activity = CURRENT_TIMESTAMP WHERE id = ?");
        $stmt->execute([$group_id]);
        echo json_encode(['success' => true]);
        break;

    case 'delete_message':
        $msg_id = $_POST['message_id'];
        $stmt = $pdo->prepare("SELECT user_id, group_id FROM group_messages WHERE id = ?");
        $stmt->execute([$msg_id]);
        $msg = $stmt->fetch();
        if (!$msg) {
            echo json_encode(['success' => false, 'message' => 'Message not found']);
            break;
        }
        if ($msg['user_id'] != $user_id && getGroupRole($pdo, $msg['group_id'], $user_id) !== 'admin' && !$is_admin_system) {
            echo json_encode(['success' => false, 'message' => 'No permission']);
            break;
        }
        $stmt = $pdo->prepare("UPDATE group_messages SET is_deleted = 1 WHERE id = ?");
        $stmt->execute([$msg_id]);
        echo json_encode(['success' => true]);
        break;

    case 'edit_message':
        $msg_id = $_POST['message_id'];
        $new_msg = trim($_POST['message']);
        $stmt = $pdo->prepare("SELECT user_id FROM group_messages WHERE id = ?");
        $stmt->execute([$msg_id]);
        $msg = $stmt->fetch();
        if ($msg['user_id'] != $user_id) {
            echo json_encode(['success' => false, 'message' => 'No permission']);
            break;
        }
        $stmt = $pdo->prepare("UPDATE group_messages SET message = ?, is_edited = 1 WHERE id = ?");
        $stmt->execute([$new_msg, $msg_id]);
        echo json_encode(['success' => true]);
        break;

    case 'remove_admin_role':
        $group_id = $_POST['group_id'];
        $target_user_id = $_POST['target_user_id'];
        if (!$is_admin_system) {
            echo json_encode(['success' => false, 'message' => 'Only System Admin can do this']);
            break;
        }
        $stmt = $pdo->prepare("UPDATE group_members SET role = 'member' WHERE group_id = ? AND user_id = ?");
        $stmt->execute([$group_id, $target_user_id]);
        echo json_encode(['success' => true]);
        break;

    case 'approve_member':
        $group_id = $_POST['group_id'];
        $target_user_id = $_POST['target_user_id'];
        if (getGroupRole($pdo, $group_id, $user_id) !== 'admin' && !$is_admin_system) {
            echo json_encode(['success' => false, 'message' => 'No permission']);
            break;
        }
        $stmt = $pdo->prepare("UPDATE group_members SET status = 'approved' WHERE group_id = ? AND user_id = ?");
        $stmt->execute([$group_id, $target_user_id]);
        echo json_encode(['success' => true]);
        break;

    case 'reject_member':
        $group_id = $_POST['group_id'];
        $target_user_id = $_POST['target_user_id'];
        if (getGroupRole($pdo, $group_id, $user_id) !== 'admin' && !$is_admin_system) {
            echo json_encode(['success' => false, 'message' => 'No permission']);
            break;
        }
        $stmt = $pdo->prepare("DELETE FROM group_members WHERE group_id = ? AND user_id = ? AND status = 'pending'");
        $stmt->execute([$group_id, $target_user_id]);
        echo json_encode(['success' => true]);
        break;

    case 'toggle_mute_member':
        $group_id = $_POST['group_id'];
        $target_user_id = $_POST['target_user_id'];
        if (getGroupRole($pdo, $group_id, $user_id) !== 'admin' && !$is_admin_system) {
            echo json_encode(['success' => false, 'message' => 'No permission']);
            break;
        }
        $stmt = $pdo->prepare("UPDATE group_members SET is_muted = 1 - is_muted WHERE group_id = ? AND user_id = ?");
        $stmt->execute([$group_id, $target_user_id]);
        echo json_encode(['success' => true]);
        break;

    case 'get_group_media_files_links':
        $group_id = $_GET['group_id'];
        if (!isMemberOfGroup($pdo, $group_id, $user_id)) {
            echo json_encode(['success' => false, 'message' => 'Not a member of this group.']);
            break;
        }

        $media = [];
        $files = [];
        $links = [];

        // Fetch media (images)
        $stmt = $pdo->prepare("SELECT attachment_path FROM group_messages WHERE group_id = ? AND message_type = 'image' AND attachment_path IS NOT NULL AND is_deleted = 0 ORDER BY created_at DESC");
        $stmt->execute([$group_id]);
        $media = $stmt->fetchAll(PDO::FETCH_COLUMN);

        // Fetch files (currently only images are attachments, but can be extended)
        // For now, files will also be images
        $files = $media; 

        // Fetch links (simple regex for now)
        $stmt = $pdo->prepare("SELECT message FROM group_messages WHERE group_id = ? AND message_type = 'text' AND message REGEXP 'https?://[^\\s]+' AND is_deleted = 0 ORDER BY created_at DESC");
        $stmt->execute([$group_id]);
        $raw_links = $stmt->fetchAll(PDO::FETCH_COLUMN);
        foreach ($raw_links as $msg) {
            preg_match_all('#\bhttps?://[^,\s()<>]+(?:\([\w\d]+\)|([^,[:punct:]\s]|/))#', $msg, $matches);
            $links = array_merge($links, $matches[0]);
        }
        $links = array_unique($links); // Remove duplicates

        echo json_encode(['success' => true, 'media' => $media, 'files' => $files, 'links' => $links]);
        break;

    case 'search_messages':
        $group_id = $_GET['group_id'];
        $query = '%' . ($_GET['query'] ?? '') . '%';
        if (!isMemberOfGroup($pdo, $group_id, $user_id)) {
            echo json_encode(['success' => false, 'message' => 'Not a member of this group.']);
            break;
        }

        $stmt = $pdo->prepare("SELECT gm.id, gm.message, gm.created_at, u.username, u.full_name 
                              FROM group_messages gm 
                              JOIN users u ON gm.user_id = u.id 
                              WHERE gm.group_id = ? AND gm.message LIKE ? AND gm.is_deleted = 0 
                              ORDER BY gm.created_at DESC LIMIT 50");
        $stmt->execute([$group_id, $query]);
        echo json_encode(['success' => true, 'results' => $stmt->fetchAll()]);
        break;

    case 'leave_group':
        $group_id = $_POST['group_id'];
        $stmt = $pdo->prepare("DELETE FROM group_members WHERE group_id = ? AND user_id = ?");
        $stmt->execute([$group_id, $user_id]);
        echo json_encode(['success' => true]);
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}
?>