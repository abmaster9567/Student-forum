<?php
require_once '../conn/config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Get user details
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Get user stats
$stmt = $conn->prepare("
    SELECT 
        (SELECT COUNT(*) FROM group_members WHERE user_id = ?) as groups_count,
        (SELECT COUNT(*) FROM forum_questions WHERE user_id = ?) as questions_count,
        (SELECT COUNT(*) FROM forum_answers WHERE user_id = ?) as answers_count,
        (SELECT COUNT(*) FROM resources WHERE user_id = ?) as resources_count
");
$stmt->bind_param("iiii", $user_id, $user_id, $user_id, $user_id);
$stmt->execute();
$stats = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Get recent activity
$stmt = $conn->prepare("
    SELECT * FROM activity_log 
    WHERE user_id = ? 
    ORDER BY created_at DESC 
    LIMIT 10
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$activities = $stmt->get_result();
$stmt->close();
include 'header.php'; 
include 'sidebar.php'; 
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - Student Forum</title>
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

        .profile-wrapper {
            margin-left: 265px;
            padding: 40px;
        }

        .profile-container {
            max-width: 1200px;
            margin: 0 auto;
        }

        /* Profile Header */
        .profile-header {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 40px;
            margin-bottom: 32px;
            position: relative;
        }

        .profile-cover {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 120px;
            background: linear-gradient(135deg, #47b4eb 0%, #3a9ed4 100%);
            border-radius: 12px 12px 0 0;
        }

        .profile-content {
            position: relative;
            display: flex;
            align-items: flex-end;
            gap: 24px;
        }

        .profile-avatar-wrapper {
            position: relative;
        }

        .profile-avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            border: 4px solid var(--card-bg);
            background-size: cover;
            background-position: center;
            cursor: pointer;
        }

        .avatar-upload-btn {
            position: absolute;
            bottom: 0;
            right: 0;
            width: 36px;
            height: 36px;
            background: var(--primary-color);
            border-radius: 50%;
            border: 3px solid var(--card-bg);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: background 0.2s;
        }

        .avatar-upload-btn:hover {
            background: #3a9ed4;
        }

        .avatar-upload-btn .material-symbols-rounded {
            font-size: 18px;
            color: white;
        }

        .profile-info {
            flex: 1;
        }

        .profile-info h1 {
            font-size: 32px;
            font-weight: 800;
            margin-bottom: 8px;
        }

        .profile-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            color: #93b6c8;
            font-size: 14px;
            margin-bottom: 16px;
        }

        .profile-meta-item {
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .profile-meta-item span {
            color: #f6f7f8;
        }

        .profile-meta-item .material-symbols-rounded {
            font-size: 18px;
        }

        .profile-bio {
            color: #93b6c8;
            line-height: 1.6;
            margin-bottom: 16px;
        }

        .edit-profile-btn {
            padding: 10px 20px;
            background: var(--primary-color);
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: background 0.2s;
        }

        .edit-profile-btn:hover {
            background: #3a9ed4;
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 32px;
        }

        .stat-card {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 24px;
            text-align: center;
        }

        .stat-card .material-symbols-rounded {
            font-size: 36px;
            color: var(--primary-color);
            margin-bottom: 12px;
        }

        .stat-card h3 {
            font-size: 32px;
            font-weight: 800;
            margin-bottom: 4px;
        }

        .stat-card p {
            color: #93b6c8;
            font-size: 14px;
        }

        /* Tabs */
        .profile-tabs {
            display: flex;
            gap: 8px;
            margin-bottom: 24px;
            border-bottom: 1px solid var(--border-color);
        }

        .tab-btn {
            padding: 12px 24px;
            background: none;
            border: none;
            color: #93b6c8;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            border-bottom: 2px solid transparent;
            transition: all 0.2s;
        }

        .tab-btn:hover {
            color: var(--primary-color);
        }

        .tab-btn.active {
            color: var(--primary-color);
            border-bottom-color: var(--primary-color);
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
        }

        /* Activity Feed */
        .activity-list {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 24px;
        }

        .activity-item {
            display: flex;
            gap: 16px;
            padding: 16px 0;
            border-bottom: 1px solid var(--border-color);
        }

        .activity-item:last-child {
            border-bottom: none;
        }

        .activity-icon {
            width: 40px;
            height: 40px;
            background: #243b47;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .activity-icon .material-symbols-rounded {
            font-size: 20px;
            color: var(--primary-color);
        }

        .activity-content {
            flex: 1;
        }

        .activity-content h4 {
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 4px;
        }

        .activity-content p {
            font-size: 13px;
            color: #93b6c8;
        }

        .activity-time {
            font-size: 12px;
            color: #93b6c8;
        }

        /* Edit Form */
        .edit-form {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 24px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
            margin-bottom: 20px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .form-group label {
            font-size: 14px;
            font-weight: 600;
        }

        .form-group input,
        .form-group textarea {
            padding: 12px;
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
            min-height: 100px;
            resize: vertical;
        }

        .form-group.full-width {
            grid-column: 1 / -1;
        }

        .form-actions {
            display: flex;
            gap: 12px;
            justify-content: flex-end;
        }

        .btn {
            padding: 12px 24px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            border: none;
            transition: all 0.2s;
        }

        .btn-primary {
            background: var(--primary-color);
            color: white;
        }

        .btn-primary:hover {
            background: #3a9ed4;
        }

        .btn-secondary {
            background: #243b47;
            color: var(--bg-light);
        }

        .btn-secondary:hover {
            background: #2d4f5f;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #93b6c8;
        }

        .empty-state .material-symbols-rounded {
            font-size: 64px;
            margin-bottom: 16px;
            opacity: 0.5;
        }

        /* Responsive */
        @media (max-width: 1024px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 768px) {
            .profile-wrapper {
                margin-left: 0;
                padding: 20px;
            }
            .profile-container {
                margin-top: 60px;
            }

            .profile-header {
                padding: 24px;
            }

            .profile-content {
                flex-direction: column;
                align-items: center;
                text-align: center;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }

            .profile-tabs {
                overflow-x: auto;
            }
        }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>

    <div class="profile-wrapper">
        <div class="profile-container">
            <!-- Profile Header -->
            <div class="profile-header">
                <div class="profile-cover"></div>
                <div class="profile-content">
                    <div class="profile-avatar-wrapper">
                        <div class="profile-avatar" style="background-image: url('<?php echo $user['profile_picture'] ? '../' . htmlspecialchars($user['profile_picture']) : 'https://ui-avatars.com/api/?name=' . urlencode($user['fullname']) . '&background=47b4eb&color=fff&size=200'; ?>');">
                        </div>
                        <div class="avatar-upload-btn" onclick="document.getElementById('avatarInput').click()">
                            <span class="material-symbols-rounded">photo_camera</span>
                        </div>
                        <input type="file" id="avatarInput" accept="image/*" style="display: none;" onchange="uploadAvatar(this)">
                    </div>
                    <div class="profile-info">
                        <h1><?php echo htmlspecialchars($user['fullname']); ?></h1>
                        <div class="profile-meta">
                            <div class="profile-meta-item">
                                <span class="material-symbols-rounded">school</span>
                                <span><?php echo htmlspecialchars($user['institution']); ?></span>
                            </div>
                            <div class="profile-meta-item">
                                <span class="material-symbols-rounded">book</span>
                                <span><?php echo htmlspecialchars($user['course']); ?></span>
                            </div>
                            <div class="profile-meta-item">
                                <span class="material-symbols-rounded">school</span>
                                <span><?php echo htmlspecialchars($user['level']); ?></span>
                            </div>
                            <div class="profile-meta-item">
                                <span class="material-symbols-rounded">email</span>
                                <span><?php echo htmlspecialchars($user['email']); ?></span>
                            </div>
                        </div>
                        <?php if ($user['bio']): ?>
                            <p class="profile-bio"><?php echo htmlspecialchars($user['bio']); ?></p>
                        <?php else: ?>
                            <p class="profile-bio" style="opacity: 0.6;">No bio added yet. Click "Edit Profile" to add one!</p>
                        <?php endif; ?>
                        <button class="edit-profile-btn" onclick="showTab('edit')">
                            <span class="material-symbols-rounded">edit</span>
                            Edit Profile
                        </button>
                    </div>
                </div>
            </div>

            <!-- Stats Grid -->
            <div class="stats-grid">
                <div class="stat-card">
                    <span class="material-symbols-rounded">groups</span>
                    <h3><?php echo $stats['groups_count']; ?></h3>
                    <p>Groups Joined</p>
                </div>
                <div class="stat-card">
                    <span class="material-symbols-rounded">help</span>
                    <h3><?php echo $stats['questions_count']; ?></h3>
                    <p>Questions Asked</p>
                </div>
                <div class="stat-card">
                    <span class="material-symbols-rounded">chat</span>
                    <h3><?php echo $stats['answers_count']; ?></h3>
                    <p>Answers Given</p>
                </div>
                <div class="stat-card">
                    <span class="material-symbols-rounded">folder</span>
                    <h3><?php echo $stats['resources_count']; ?></h3>
                    <p>Resources Shared</p>
                </div>
            </div>

            <!-- Tabs -->
            <div class="profile-tabs">
                <button class="tab-btn active" onclick="showTab('activity')">Activity</button>
                <button class="tab-btn" onclick="showTab('edit')">Edit Profile</button>
            </div>

            <!-- Activity Tab -->
            <div id="activityTab" class="tab-content active">
                <div class="activity-list">
                    <h3 style="margin-bottom: 20px;">Recent Activity</h3>
                    <?php if ($activities->num_rows > 0): ?>
                        <?php while ($activity = $activities->fetch_assoc()): 
                            $icon = 'notifications';
                            if (strpos($activity['action'], 'question') !== false) $icon = 'help';
                            elseif (strpos($activity['action'], 'answer') !== false) $icon = 'chat';
                            elseif (strpos($activity['action'], 'group') !== false) $icon = 'groups';
                            elseif (strpos($activity['action'], 'resource') !== false) $icon = 'folder';
                        ?>
                            <div class="activity-item">
                                <div class="activity-icon">
                                    <span class="material-symbols-rounded"><?php echo $icon; ?></span>
                                </div>
                                <div class="activity-content">
                                    <h4><?php echo htmlspecialchars($activity['action']); ?></h4>
                                    <p><?php echo date('M d, Y g:i A', strtotime($activity['created_at'])); ?></p>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <span class="material-symbols-rounded">notifications_off</span>
                            <h3>No activity yet</h3>
                            <p>Start participating to see your activity here!</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Edit Profile Tab -->
            <div id="editTab" class="tab-content">
                <div class="edit-form">
                    <h3 style="margin-bottom: 20px;">Edit Profile Information</h3>
                    <form id="editProfileForm">
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="fullname">Full Name</label>
                                <input type="text" id="fullname" value="<?php echo htmlspecialchars($user['fullname']); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="email">Email Address</label>
                                <input type="email" id="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="phone">Phone Number</label>
                                <input type="tel" id="phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" placeholder="Optional">
                            </div>
                            <div class="form-group">
                                <label for="institution">Institution</label>
                                <input type="text" id="institution" value="<?php echo htmlspecialchars($user['institution']); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="course">Course / Department</label>
                                <input type="text" id="course" value="<?php echo htmlspecialchars($user['course']); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="level">Year / Level</label>
                                <input type="text" id="level" value="<?php echo htmlspecialchars($user['level']); ?>" required>
                            </div>
                            <div class="form-group full-width">
                                <label for="bio">Bio</label>
                                <textarea id="bio" placeholder="Tell us about yourself..."><?php echo htmlspecialchars($user['bio'] ?? ''); ?></textarea>
                            </div>
                            <div class="form-group full-width">
                                <label for="interests">Areas of Interest (comma-separated)</label>
                                <input type="text" id="interests" value="<?php echo htmlspecialchars($user['areas_of_interest'] ?? ''); ?>" placeholder="e.g., Web Development, Machine Learning, Data Science">
                            </div>
                        </div>
                        <div class="form-actions">
                            <button type="button" class="btn btn-secondary" onclick="showTab('activity')">Cancel</button>
                            <button type="submit" class="btn btn-primary">Save Changes</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        function showTab(tabName) {
            // Update tab buttons
            document.querySelectorAll('.tab-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            event.target.classList.add('active');

            // Update tab content
            document.querySelectorAll('.tab-content').forEach(content => {
                content.classList.remove('active');
            });
            document.getElementById(tabName + 'Tab').classList.add('active');
        }

        function uploadAvatar(input) {
            if (input.files && input.files[0]) {
                const formData = new FormData();
                formData.append('avatar', input.files[0]);

                Swal.fire({
                    title: 'Uploading...',
                    text: 'Please wait',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });

                fetch('update-avatar.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Avatar Updated!',
                            text: data.message,
                            confirmButtonText: 'Okay',
                            confirmButtonColor: '#47b4eb',
                            background: '#1a2a32',
                            color: '#f6f7f8'
                        }).then(() => location.reload());
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Upload Failed',
                            text: data.message,
                            confirmButtonText: 'Okay',
                            confirmButtonColor: '#47b4eb',
                            background: '#1a2a32',
                            color: '#f6f7f8'
                        });
                    }
                })
                .catch(error => {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'An error occurred',
                        confirmButtonText: 'Okay',
                        confirmButtonColor: '#47b4eb',
                        background: '#1a2a32',
                        color: '#f6f7f8'
                    });
                });
            }
        }

        document.getElementById('editProfileForm').addEventListener('submit', function(e) {
            e.preventDefault();

            const formData = {
                fullname: document.getElementById('fullname').value,
                email: document.getElementById('email').value,
                phone: document.getElementById('phone').value,
                institution: document.getElementById('institution').value,
                course: document.getElementById('course').value,
                level: document.getElementById('level').value,
                bio: document.getElementById('bio').value,
                interests: document.getElementById('interests').value
            };

            Swal.fire({
                title: 'Saving...',
                text: 'Please wait',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            fetch('update-profile.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(formData)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Profile Updated!',
                        text: data.message,
                        confirmButtonText: 'Okay',
                        confirmButtonColor: '#47b4eb',
                        background: '#1a2a32',
                        color: '#f6f7f8'
                    }).then(() => location.reload());
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Update Failed',
                        text: data.message,
                        confirmButtonText: 'Okay',
                        confirmButtonColor: '#47b4eb',
                        background: '#1a2a32',
                        color: '#f6f7f8'
                    });
                }
            })
            .catch(error => {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'An error occurred',
                    confirmButtonText: 'Okay',
                    confirmButtonColor: '#47b4eb',
                    background: '#1a2a32',
                    color: '#f6f7f8'
                });
            });
        });
    </script>
</body>
</html>