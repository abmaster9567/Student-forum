<?php
require_once '../conn/config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_SESSION['user_id'];
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $is_private = isset($_POST['is_private']) ? 1 : 0;
    
    // Validation
    if (empty($name)) {
        $errors[] = "Group name is required";
    }
    
    if (empty($description)) {
        $errors[] = "Description is required";
    }
    
    // Handle image upload
    $cover_image = null;
    if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] === 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $filename = $_FILES['cover_image']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if (in_array($ext, $allowed)) {
            $new_filename = uniqid() . '.' . $ext;
            $upload_path = '../uploads/groups/' . $new_filename;
            
            // Create directory if it doesn't exist
            if (!is_dir('../uploads/groups')) {
                mkdir('../uploads/groups', 0777, true);
            }
            
            if (move_uploaded_file($_FILES['cover_image']['tmp_name'], $upload_path)) {
                $cover_image = 'uploads/groups/' . $new_filename;
            }
        } else {
            $errors[] = "Only JPG, JPEG, PNG & GIF files are allowed";
        }
    }
    
    // Insert group if no errors
    if (empty($errors)) {
        $stmt = $conn->prepare("INSERT INTO groups (name, description, cover_image, created_by, is_private, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
        $stmt->bind_param("sssii", $name, $description, $cover_image, $user_id, $is_private);
        
        if ($stmt->execute()) {
            $group_id = $conn->insert_id;
            
            // Add creator as admin member
            $stmt2 = $conn->prepare("INSERT INTO group_members (group_id, user_id, role, joined_at) VALUES (?, ?, 'admin', NOW())");
            $stmt2->bind_param("ii", $group_id, $user_id);
            $stmt2->execute();
            $stmt2->close();
            
            // Update member count
            $conn->query("UPDATE groups SET member_count = 1 WHERE id = $group_id");
            
            $_SESSION['success_message'] = "Group created successfully!";
            header("Location: group-detail.php?id=" . $group_id);
            exit;
        } else {
            $errors[] = "Failed to create group. Please try again.";
        }
        $stmt->close();
    }
    
    if (!empty($errors)) {
        $_SESSION['errors'] = $errors;
    }
}

// Get errors from session
$errors = $_SESSION['errors'] ?? [];
unset($_SESSION['errors']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Group - Student Forum</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded" />
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;700;800&display=swap" rel="stylesheet"/>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,200..800;1,200..800&display=swap');

        :root {
            --primary-color: #47b4eb;
            --bg-light: #f6f7f8;
            --bg-dark: #111c21;
            --card-bg: #1a2a32;
            --border-color: #345565;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: "Plus Jakarta Sans", sans-serif;
            background-color: var(--bg-dark);
            color: var(--bg-light);
        }

        .create-wrapper {
            margin-left: 265px;
            padding: 40px;
            min-height: 100vh;
        }

        .create-container {
            max-width: 800px;
            margin: 0 auto;
        }

        .page-header {
            margin-bottom: 32px;
        }

        .page-header h1 {
            font-size: 36px;
            font-weight: 800;
            margin-bottom: 8px;
            color: var(--bg-light);
        }

        .page-header p {
            font-size: 16px;
            color: #93b6c8;
        }

        .form-card {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 32px;
        }

        .form-group {
            margin-bottom: 24px;
        }

        .form-group label {
            display: block;
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 8px;
            color: var(--bg-light);
        }

        .form-group input[type="text"],
        .form-group textarea {
            width: 100%;
            padding: 12px 16px;
            border-radius: 8px;
            border: 1px solid var(--border-color);
            background: #243b47;
            color: var(--bg-light);
            font-family: "Plus Jakarta Sans", sans-serif;
            font-size: 14px;
        }

        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--primary-color);
        }

        .form-group textarea {
            min-height: 120px;
            resize: vertical;
        }

        .upload-area {
            border: 2px dashed var(--border-color);
            border-radius: 8px;
            padding: 40px;
            text-align: center;
            cursor: pointer;
            transition: all 0.2s;
        }

        .upload-area:hover {
            border-color: var(--primary-color);
            background: rgba(71, 180, 235, 0.05);
        }

        .upload-area .material-symbols-rounded {
            font-size: 48px;
            color: #93b6c8;
            margin-bottom: 12px;
        }

        .upload-area p {
            color: #93b6c8;
            font-size: 14px;
        }

        .upload-area input[type="file"] {
            display: none;
        }

        .checkbox-wrapper {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .checkbox-wrapper input[type="checkbox"] {
            width: 20px;
            height: 20px;
            cursor: pointer;
        }

        .checkbox-wrapper label {
            cursor: pointer;
            margin: 0;
        }

        .form-actions {
            display: flex;
            gap: 12px;
            margin-top: 32px;
        }

        .btn {
            padding: 12px 24px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            transition: all 0.2s;
            border: none;
            font-family: "Plus Jakarta Sans", sans-serif;
        }

        .btn-primary {
            background: var(--primary-color);
            color: white;
            flex: 1;
        }

        .btn-primary:hover {
            background: #3a9ed4;
        }

        .btn-secondary {
            background: #243b47;
            color: var(--bg-light);
            padding: 12px 24px;
            text-decoration: none;
            display: inline-block;
        }

        .btn-secondary:hover {
            background: #2d4f5f;
        }

        .preview-image {
            max-width: 200px;
            margin-top: 12px;
            border-radius: 8px;
            display: none;
        }

        @media (max-width: 768px) {
            .create-wrapper {
                margin-left: 0;
                padding: 20px;
            }

            .form-card {
                padding: 24px;
            }

            .page-header h1 {
                font-size: 28px;
            }
        }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>

    <div class="create-wrapper">
        <div class="create-container">
            <div class="page-header">
                <h1>Create a New Group</h1>
                <p>Start a community for your classmates and friends.</p>
            </div>

            <div class="form-card">
                <form action="create-group.php" method="POST" enctype="multipart/form-data">
                    <div class="form-group">
                        <label for="name">Group Name *</label>
                        <input type="text" id="name" name="name" placeholder="e.g., Computer Science 300L" required>
                    </div>

                    <div class="form-group">
                        <label for="description">Description *</label>
                        <textarea id="description" name="description" placeholder="Describe what your group is about..." required></textarea>
                    </div>

                    <div class="form-group">
                        <label>Cover Image (Optional)</label>
                        <div class="upload-area" onclick="document.getElementById('cover_image').click()">
                            <span class="material-symbols-rounded">cloud_upload</span>
                            <p><strong>Click to upload</strong> or drag and drop</p>
                            <p style="font-size: 12px; margin-top: 8px;">PNG, JPG, GIF up to 5MB</p>
                            <input type="file" id="cover_image" name="cover_image" accept="image/*" onchange="previewImage(event)">
                        </div>
                        <img id="imagePreview" class="preview-image">
                    </div>

                    <div class="form-group">
                        <div class="checkbox-wrapper">
                            <input type="checkbox" id="is_private" name="is_private">
                            <label for="is_private">Make this group private (requires approval to join)</label>
                        </div>
                    </div>

                    <div class="form-actions">
                        <a href="my-groups.php" class="btn btn-secondary">Cancel</a>
                        <button type="submit" class="btn btn-primary">Create Group</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function previewImage(event) {
            const file = event.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const preview = document.getElementById('imagePreview');
                    preview.src = e.target.result;
                    preview.style.display = 'block';
                }
                reader.readAsDataURL(file);
            }
        }

        // Show errors if any
        <?php if (!empty($errors)): ?>
            Swal.fire({
                icon: 'error',
                title: 'Validation Error',
                html: '<?php echo implode("<br>", array_map("htmlspecialchars", $errors)); ?>',
                confirmButtonColor: '#47b4eb',
                background: '#1a2a32',
                color: '#f6f7f8',
                confirmButtonText: 'Okay'
            });
        <?php endif; ?>
    </script>
</body>
</html>