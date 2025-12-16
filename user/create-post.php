<?php
require_once '../conn/config.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login first']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_SESSION['user_id'];
    $group_id = isset($_POST['group_id']) ? intval($_POST['group_id']) : 0;
    $content = isset($_POST['content']) ? trim($_POST['content']) : '';

    // Validation
    if ($group_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid group ID']);
        exit;
    }

    if (empty($content)) {
        echo json_encode(['success' => false, 'message' => 'Post content cannot be empty']);
        exit;
    }

    if (strlen($content) > 5000) {
        echo json_encode(['success' => false, 'message' => 'Post is too long (max 5000 characters)']);
        exit;
    }

    // Check if user is a member of the group
    $stmt = $conn->prepare("SELECT id FROM group_members WHERE user_id = ? AND group_id = ?");
    $stmt->bind_param("ii", $user_id, $group_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'You must be a member to post in this group']);
        exit;
    }
    $stmt->close();

    // Handle file attachment if provided
    $attachment = null;
    if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] === 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'doc', 'docx'];
        $filename = $_FILES['attachment']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if (in_array($ext, $allowed)) {
            $new_filename = uniqid() . '_' . time() . '.' . $ext;
            $upload_path = '../uploads/posts/' . $new_filename;
            
            // Create directory if it doesn't exist
            if (!is_dir('../uploads/posts')) {
                mkdir('../uploads/posts', 0777, true);
            }
            
            if (move_uploaded_file($_FILES['attachment']['tmp_name'], $upload_path)) {
                $attachment = 'uploads/posts/' . $new_filename;
            }
        }
    }

    // Insert post
    $stmt = $conn->prepare("INSERT INTO posts (user_id, group_id, content, attachment, created_at) VALUES (?, ?, ?, ?, NOW())");
    $stmt->bind_param("iiss", $user_id, $group_id, $content, $attachment);
    
    if ($stmt->execute()) {
        $post_id = $conn->insert_id;
        
        // Create notification for other group members (optional)
        $stmt2 = $conn->prepare("
            INSERT INTO notifications (user_id, type, title, message, link, created_at)
            SELECT gm.user_id, 'new_post', 'New Post in Group', 
                   CONCAT(?, ' posted in a group you are in'), 
                   CONCAT('group-detail.php?id=', ?),
                   NOW()
            FROM group_members gm
            WHERE gm.group_id = ? AND gm.user_id != ?
        ");
        $stmt2->bind_param("siii", $_SESSION['fullname'], $group_id, $group_id, $user_id);
        $stmt2->execute();
        $stmt2->close();
        
        echo json_encode([
            'success' => true,
            'message' => 'Post created successfully',
            'post_id' => $post_id
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to create post']);
    }
    
    $stmt->close();
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>