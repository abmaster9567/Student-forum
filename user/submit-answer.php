<?php
require_once '../conn/config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login first']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_SESSION['user_id'];
    $question_id = isset($_POST['question_id']) ? intval($_POST['question_id']) : 0;
    $content = isset($_POST['content']) ? trim($_POST['content']) : '';

    if ($question_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid question ID']);
        exit;
    }

    if (empty($content)) {
        echo json_encode(['success' => false, 'message' => 'Answer content is required']);
        exit;
    }

    if (strlen($content) < 10) {
        echo json_encode(['success' => false, 'message' => 'Answer must be at least 10 characters']);
        exit;
    }

    // Insert answer
    $stmt = $conn->prepare("INSERT INTO forum_answers (question_id, user_id, content, created_at) VALUES (?, ?, ?, NOW())");
    $stmt->bind_param("iis", $question_id, $user_id, $content);
    
    if ($stmt->execute()) {
        // Update answer count in question
        $conn->query("UPDATE forum_questions SET answer_count = answer_count + 1 WHERE id = $question_id");
        
        echo json_encode([
            'success' => true,
            'message' => 'Answer posted successfully!'
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to post answer']);
    }
    
    $stmt->close();
}
?>