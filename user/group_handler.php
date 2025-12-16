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

    if ($group_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid group ID']);
        exit;
    }

    // Check if group exists
    $stmt = $conn->prepare("SELECT name FROM groups WHERE id = ?");
    $stmt->bind_param("i", $group_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Group not found']);
        exit;
    }
    
    $group = $result->fetch_assoc();
    $stmt->close();

    // Check if already a member
    $stmt = $conn->prepare("SELECT id FROM group_members WHERE user_id = ? AND group_id = ?");
    $stmt->bind_param("ii", $user_id, $group_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        echo json_encode(['success' => false, 'message' => 'You are already a member of this group']);
        exit;
    }
    $stmt->close();

    // Add user to group
    $stmt = $conn->prepare("INSERT INTO group_members (group_id, user_id, role, joined_at) VALUES (?, ?, 'member', NOW())");
    $stmt->bind_param("ii", $group_id, $user_id);
    
    if ($stmt->execute()) {
        // Update member count
        $conn->query("UPDATE groups SET member_count = member_count + 1 WHERE id = $group_id");
        
        echo json_encode([
            'success' => true, 
            'message' => 'Successfully joined ' . $group['name']
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to join group']);
    }
    
    $stmt->close();
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>