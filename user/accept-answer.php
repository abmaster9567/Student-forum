<?php
require_once '../conn/config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login first']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_SESSION['user_id'];
    $answer_id = isset($_POST['answer_id']) ? intval($_POST['answer_id']) : 0;
    $question_id = isset($_POST['question_id']) ? intval($_POST['question_id']) : 0;

    if ($answer_id <= 0 || $question_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid IDs']);
        exit;
    }

    // Check if user is the question owner
    $stmt = $conn->prepare("SELECT user_id FROM forum_questions WHERE id = ?");
    $stmt->bind_param("i", $question_id);
    $stmt->execute();
    $question = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$question || $question['user_id'] != $user_id) {
        echo json_encode(['success' => false, 'message' => 'Only the question owner can accept answers']);
        exit;
    }

    // Unmark all other answers for this question
    $stmt = $conn->prepare("UPDATE forum_answers SET is_accepted = 0 WHERE question_id = ?");
    $stmt->bind_param("i", $question_id);
    $stmt->execute();
    $stmt->close();

    // Mark this answer as accepted
    $stmt = $conn->prepare("UPDATE forum_answers SET is_accepted = 1 WHERE id = ?");
    $stmt->bind_param("i", $answer_id);
    
    if ($stmt->execute()) {
        // Mark question as answered
        $conn->query("UPDATE forum_questions SET is_answered = 1 WHERE id = $question_id");
        
        echo json_encode([
            'success' => true,
            'message' => 'Answer accepted successfully!'
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to accept answer']);
    }
    
    $stmt->close();
}
?>