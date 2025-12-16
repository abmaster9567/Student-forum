<?php
require_once '../conn/config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login first']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_SESSION['user_id'];
    
    if (!isset($_FILES['avatar']) || $_FILES['avatar']['error'] !== 0) {
        echo json_encode(['success' => false, 'message' => 'Please select an image']);
        exit;
    }
    
    $file = $_FILES['avatar'];
    $allowed = ['jpg', 'jpeg', 'png', 'gif'];
    $filename = $file['name'];
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    
    if (!in_array($ext, $allowed)) {
        echo json_encode(['success' => false, 'message' => 'Only JPG, PNG, GIF images are allowed']);
        exit;
    }
    
    // Check file size (2MB max)
    if ($file['size'] > 2 * 1024 * 1024) {
        echo json_encode(['success' => false, 'message' => 'Image size must be less than 2MB']);
        exit;
    }
    
    // Create upload directory if it doesn't exist
    $upload_dir = '../uploads/avatars/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    // Generate unique filename
    $new_filename = 'avatar_' . $user_id . '_' . time() . '.' . $ext;
    $upload_path = $upload_dir . $new_filename;
    
    // Get old avatar to delete
    $stmt = $conn->prepare("SELECT profile_picture FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $old_avatar = $result->fetch_assoc()['profile_picture'];
    $stmt->close();
    
    if (move_uploaded_file($file['tmp_name'], $upload_path)) {
        $file_path = 'uploads/avatars/' . $new_filename;
        
        // Update database
        $stmt = $conn->prepare("UPDATE users SET profile_picture = ?, updated_at = NOW() WHERE id = ?");
        $stmt->bind_param("si", $file_path, $user_id);
        
        if ($stmt->execute()) {
            // Delete old avatar if exists and is not default
            if ($old_avatar && file_exists('../' . $old_avatar)) {
                unlink('../' . $old_avatar);
            }
            
            // Log activity
            $action = "Updated profile picture";
            $log_stmt = $conn->prepare("INSERT INTO activity_log (user_id, action, created_at) VALUES (?, ?, NOW())");
            $log_stmt->bind_param("is", $user_id, $action);
            $log_stmt->execute();
            $log_stmt->close();
            
            echo json_encode([
                'success' => true,
                'message' => 'Profile picture updated successfully!',
                'avatar_url' => $file_path
            ]);
        } else {
            // Delete uploaded file if database update fails
            unlink($upload_path);
            echo json_encode(['success' => false, 'message' => 'Failed to update profile picture']);
        }
        $stmt->close();
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to upload image']);
    }
}
?>