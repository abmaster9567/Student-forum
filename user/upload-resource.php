<?php
require_once '../conn/config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login first']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_SESSION['user_id'];
    $title = isset($_POST['title']) ? trim($_POST['title']) : '';
    $description = isset($_POST['description']) ? trim($_POST['description']) : '';
    $tags = isset($_POST['tags']) ? trim($_POST['tags']) : '';

    // Validation
    if (empty($title)) {
        echo json_encode(['success' => false, 'message' => 'Title is required']);
        exit;
    }

    if (!isset($_FILES['file']) || $_FILES['file']['error'] !== 0) {
        echo json_encode(['success' => false, 'message' => 'Please select a file to upload']);
        exit;
    }

    $file = $_FILES['file'];
    $allowed = ['pdf', 'doc', 'docx', 'png', 'jpg', 'jpeg', 'zip', 'rar'];
    $filename = $file['name'];
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

    if (!in_array($ext, $allowed)) {
        echo json_encode(['success' => false, 'message' => 'Only PDF, DOC, DOCX, PNG, JPG, ZIP files are allowed']);
        exit;
    }

    // Check file size (10MB max)
    if ($file['size'] > 10 * 1024 * 1024) {
        echo json_encode(['success' => false, 'message' => 'File size must be less than 10MB']);
        exit;
    }

    // Create upload directory if it doesn't exist
    $upload_dir = '../uploads/resources/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }

    // Generate unique filename
    $new_filename = uniqid() . '_' . time() . '.' . $ext;
    $upload_path = $upload_dir . $new_filename;

    if (move_uploaded_file($file['tmp_name'], $upload_path)) {
        $file_path = 'uploads/resources/' . $new_filename;
        $file_size = $file['size'];
        $file_type = $ext;

        // Insert resource
        $stmt = $conn->prepare("INSERT INTO resources (user_id, title, description, file_path, file_type, file_size, tags, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
        $stmt->bind_param("issssss", $user_id, $title, $description, $file_path, $file_type, $file_size, $tags);

        if ($stmt->execute()) {
            echo json_encode([
                'success' => true,
                'message' => 'Resource uploaded successfully!'
            ]);
        } else {
            // Delete file if database insert fails
            unlink($upload_path);
            echo json_encode(['success' => false, 'message' => 'Failed to save resource']);
        }
        $stmt->close();
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to upload file']);
    }
}
?>