<?php
require_once '../conn/config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

if (isset($_GET['id'])) {
    $resource_id = intval($_GET['id']);
    $user_id = $_SESSION['user_id'];
    
    // Get resource details
    $stmt = $conn->prepare("SELECT * FROM resources WHERE id = ?");
    $stmt->bind_param("i", $resource_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $resource = $result->fetch_assoc();
    $stmt->close();
    
    if ($resource) {
        $file_path = '../' . $resource['file_path'];
        
        if (file_exists($file_path)) {
            // Update download count
            $stmt = $conn->prepare("UPDATE resources SET downloads = downloads + 1 WHERE id = ?");
            $stmt->bind_param("i", $resource_id);
            $stmt->execute();
            $stmt->close();
            
            // Set headers for download
            header('Content-Description: File Transfer');
            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename="' . basename($resource['original_filename']) . '"');
            header('Expires: 0');
            header('Cache-Control: must-revalidate');
            header('Pragma: public');
            header('Content-Length: ' . filesize($file_path));
            
            // Clear output buffer
            ob_clean();
            flush();
            
            // Read file and send to output
            readfile($file_path);
            exit;
        } else {
            echo "File not found.";
        }
    } else {
        echo "Resource not found.";
    }
} else {
    echo "Invalid request.";
}
?>