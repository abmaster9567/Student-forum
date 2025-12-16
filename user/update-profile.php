<?php
require_once '../conn/config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login first']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_SESSION['user_id'];
    
    // Get JSON data
    $data = json_decode(file_get_contents('php://input'), true);
    
    $fullname = isset($data['fullname']) ? trim($data['fullname']) : '';
    $email = isset($data['email']) ? trim($data['email']) : '';
    $phone = isset($data['phone']) ? trim($data['phone']) : '';
    $institution = isset($data['institution']) ? trim($data['institution']) : '';
    $course = isset($data['course']) ? trim($data['course']) : '';
    $level = isset($data['level']) ? trim($data['level']) : '';
    $bio = isset($data['bio']) ? trim($data['bio']) : '';
    $interests = isset($data['interests']) ? trim($data['interests']) : '';
    
    // Validation
    if (empty($fullname) || empty($email) || empty($institution) || empty($course) || empty($level)) {
        echo json_encode(['success' => false, 'message' => 'All required fields must be filled']);
        exit;
    }
    
    // Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'message' => 'Invalid email format']);
        exit;
    }
    
    // Check if email is already taken by another user
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
    $stmt->bind_param("si", $email, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        echo json_encode(['success' => false, 'message' => 'Email already in use by another account']);
        $stmt->close();
        exit;
    }
    $stmt->close();
    
    // Update profile
    $stmt = $conn->prepare("
        UPDATE users 
        SET fullname = ?, email = ?, phone = ?, institution = ?, course = ?, level = ?, bio = ?, areas_of_interest = ?, updated_at = NOW()
        WHERE id = ?
    ");
    $stmt->bind_param("ssssssssi", $fullname, $email, $phone, $institution, $course, $level, $bio, $interests, $user_id);
    
    if ($stmt->execute()) {
        // Update session
        $_SESSION['user_fullname'] = $fullname;
        $_SESSION['user_email'] = $email;
        
        // Log activity
        $action = "Updated profile information";
        $log_stmt = $conn->prepare("INSERT INTO activity_log (user_id, action, created_at) VALUES (?, ?, NOW())");
        $log_stmt->bind_param("is", $user_id, $action);
        $log_stmt->execute();
        $log_stmt->close();
        
        echo json_encode([
            'success' => true,
            'message' => 'Profile updated successfully!'
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to update profile']);
    }
    
    $stmt->close();
}
?>