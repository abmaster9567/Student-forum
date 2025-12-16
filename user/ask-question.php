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
    $title = isset($_POST['title']) ? trim($_POST['title']) : '';
    $content = isset($_POST['content']) ? trim($_POST['content']) : '';
    $tags = isset($_POST['tags']) ? trim($_POST['tags']) : '';

    // Validation
    if (empty($title)) {
        echo json_encode(['success' => false, 'message' => 'Question title is required']);
        exit;
    }

    if (strlen($title) < 10) {
        echo json_encode(['success' => false, 'message' => 'Title must be at least 10 characters']);
        exit;
    }

    if (empty($content)) {
        echo json_encode(['success' => false, 'message' => 'Question content is required']);
        exit;
    }

    if (strlen($content) < 20) {
        echo json_encode(['success' => false, 'message' => 'Content must be at least 20 characters']);
        exit;
    }

    // Insert question
    $stmt = $conn->prepare("INSERT INTO forum_questions (user_id, title, content, tags, created_at) VALUES (?, ?, ?, ?, NOW())");
    $stmt->bind_param("isss", $user_id, $title, $content, $tags);
    
    if ($stmt->execute()) {
        $question_id = $conn->insert_id;
        
        echo json_encode([
            'success' => true,
            'message' => 'Question posted successfully!',
            'question_id' => $question_id
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to post question']);
    }
    
    $stmt->close();
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>