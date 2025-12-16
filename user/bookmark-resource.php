<?php
require_once '../conn/config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login first']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_SESSION['user_id'];
    $resource_id = isset($_POST['resource_id']) ? intval($_POST['resource_id']) : 0;
    
    if ($resource_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid resource']);
        exit;
    }
    
    // Check if already bookmarked
    $stmt = $conn->prepare("SELECT id FROM bookmarks WHERE user_id = ? AND resource_id = ?");
    $stmt->bind_param("ii", $user_id, $resource_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        // Remove bookmark
        $stmt = $conn->prepare("DELETE FROM bookmarks WHERE user_id = ? AND resource_id = ?");
        $stmt->bind_param("ii", $user_id, $resource_id);
        
        if ($stmt->execute()) {
            echo json_encode([
                'success' => true,
                'action' => 'removed',
                'message' => 'Bookmark removed'
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to remove bookmark']);
        }
    } else {
        // Add bookmark
        $stmt = $conn->prepare("INSERT INTO bookmarks (user_id, resource_id, created_at) VALUES (?, ?, NOW())");
        $stmt->bind_param("ii", $user_id, $resource_id);
        
        if ($stmt->execute()) {
            echo json_encode([
                'success' => true,
                'action' => 'added',
                'message' => 'Bookmark added'
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to add bookmark']);
        }
    }
    $stmt->close();
}
?>