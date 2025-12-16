<?php
require_once '../conn/config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$group_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($group_id <= 0) {
    header("Location: my-groups.php");
    exit;
}

// Get group details
$stmt = $conn->prepare("
    SELECT g.*, u.fullname as creator_name,
           (SELECT COUNT(*) FROM group_members WHERE group_id = g.id) as member_count
    FROM groups g
    LEFT JOIN users u ON g.created_by = u.id
    WHERE g.id = ?
");
$stmt->bind_param("i", $group_id);
$stmt->execute();
$group = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$group) {
    header("Location: my-groups.php");
    exit;
}

// Check if user is a member
$stmt = $conn->prepare("SELECT role FROM group_members WHERE group_id = ? AND user_id = ?");
$stmt->bind_param("ii", $group_id, $user_id);
$stmt->execute();
$membership = $stmt->get_result()->fetch_assoc();
$is_member = !empty($membership);
$user_role = $membership['role'] ?? null;
$stmt->close();

// Get group posts
$stmt = $conn->prepare("
    SELECT p.*, u.fullname, u.profile_picture,
           (SELECT COUNT(*) FROM comments WHERE post_id = p.id) as comment_count
    FROM posts p
    JOIN users u ON p.user_id = u.id
    WHERE p.group_id = ?
    ORDER BY p.created_at DESC
    LIMIT 20
");
$stmt->bind_param("i", $group_id);
$stmt->execute();
$posts = $stmt->get_result();
$stmt->close();

// Get group members
$stmt = $conn->prepare("
    SELECT u.fullname, u.profile_picture, gm.role, gm.joined_at
    FROM group_members gm
    JOIN users u ON gm.user_id = u.id
    WHERE gm.group_id = ?
    ORDER BY gm.joined_at DESC
    LIMIT 10
");
$stmt->bind_param("i", $group_id);
$stmt->execute();
$members = $stmt->get_result();
$stmt->close();
include 'header.php';
include 'sidebar.php';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($group['name']); ?> - Student Forum</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded" />
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;700;800&display=swap"
        rel="stylesheet" />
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

        .group-wrapper {
            margin-left: 265px;
            padding: 40px;
        }

        .group-container {
            max-width: 1400px;
            margin: 0 auto;
        }

        /* Group Header */
        .group-header {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 32px;
            margin-bottom: 32px;
            display: flex;
            gap: 24px;
        }

        .group-cover {
            width: 120px;
            height: 120px;
            border-radius: 12px;
            background-size: cover;
            background-position: center;
            flex-shrink: 0;
        }

        .group-info {
            flex: 1;
        }

        .group-info h1 {
            font-size: 32px;
            font-weight: 800;
            margin-bottom: 8px;
        }

        .group-meta {
            display: flex;
            gap: 24px;
            margin-bottom: 16px;
            font-size: 14px;
            color: #93b6c8;
        }

        .group-meta-item {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .group-description {
            color: #93b6c8;
            line-height: 1.6;
            margin-bottom: 16px;
        }

        .group-actions {
            display: flex;
            gap: 12px;
        }

        .btn {
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            border: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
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

        /* Main Layout */
        .main-layout {
            display: grid;
            grid-template-columns: 1fr 300px;
            gap: 32px;
        }

        /* Posts Section */
        .create-post {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 24px;
        }

        .create-post textarea {
            width: 100%;
            padding: 12px;
            border-radius: 8px;
            border: 1px solid var(--border-color);
            background: #243b47;
            color: var(--bg-light);
            font-family: "Plus Jakarta Sans", sans-serif;
            font-size: 14px;
            min-height: 80px;
            resize: vertical;
            margin-bottom: 12px;
        }

        .create-post textarea:focus {
            outline: none;
            border-color: var(--primary-color);
        }

        .post-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .post-card {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 16px;
        }

        .post-header {
            display: flex;
            gap: 12px;
            margin-bottom: 16px;
        }

        .post-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background-size: cover;
            background-position: center;
        }

        .post-author-info h4 {
            font-size: 15px;
            font-weight: 600;
            margin-bottom: 2px;
        }

        .post-time {
            font-size: 13px;
            color: #93b6c8;
        }

        .post-content {
            margin-bottom: 16px;
            line-height: 1.6;
        }

        .post-footer {
            display: flex;
            gap: 16px;
            padding-top: 12px;
            border-top: 1px solid var(--border-color);
        }

        .post-action {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 14px;
            color: #93b6c8;
            cursor: pointer;
            transition: color 0.2s;
        }

        .post-action:hover {
            color: var(--primary-color);
        }

        /* Sidebar */
        .sidebar-card {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
        }

        .sidebar-card h3 {
            font-size: 18px;
            font-weight: 700;
            margin-bottom: 16px;
        }

        .member-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 8px 0;
        }

        .member-avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background-size: cover;
            background-position: center;
        }

        .member-info {
            flex: 1;
        }

        .member-name {
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 2px;
        }

        .member-role {
            font-size: 12px;
            color: #93b6c8;
        }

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

        @media (max-width: 1024px) {
            .main-layout {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .group-wrapper {
                margin-left: 0;
                padding: 20px;
            }

            .group-header {
                flex-direction: column;
            }

            .group-info h1 {
                font-size: 24px;
            }
        }
    </style>
</head>

<body>
    <?php include 'sidebar.php'; ?>

    <div class="group-wrapper">
        <div class="group-container">
            <!-- Group Header -->
            <div class="group-header">
                <div class="group-cover"
                    style="background-image: url('<?php echo $group['cover_image'] ? '../' . htmlspecialchars($group['cover_image']) : 'https://via.placeholder.com/120'; ?>');">
                </div>
                <div class="group-info">
                    <h1><?php echo htmlspecialchars($group['name']); ?></h1>
                    <div class="group-meta">
                        <div class="group-meta-item">
                            <span class="material-symbols-rounded">groups</span>
                            <span><?php echo $group['member_count']; ?> Members</span>
                        </div>
                        <div class="group-meta-item">
                            <span class="material-symbols-rounded">person</span>
                            <span>Created by <?php echo htmlspecialchars($group['creator_name']); ?></span>
                        </div>
                        <?php if ($group['is_private']): ?>
                            <div class="group-meta-item">
                                <span class="material-symbols-rounded">lock</span>
                                <span>Private</span>
                            </div>
                        <?php endif; ?>
                    </div>
                    <p class="group-description"><?php echo htmlspecialchars($group['description']); ?></p>
                    <div class="group-actions">
                        <?php if (!$is_member): ?>
                            <button class="btn btn-primary" onclick="joinGroup(<?php echo $group_id; ?>)">
                                <span class="material-symbols-rounded">add</span>
                                Join Group
                            </button>
                        <?php else: ?>
                            <button class="btn btn-secondary" onclick="leaveGroup(<?php echo $group_id; ?>)">
                                <span class="material-symbols-rounded">exit_to_app</span>
                                Leave Group
                            </button>
                        <?php endif; ?>
                        <button class="btn btn-secondary">
                            <span class="material-symbols-rounded">share</span>
                            Share
                        </button>
                    </div>
                </div>
            </div>

            <div class="main-layout">
                <!-- Posts Section -->
                <div class="posts-section">
                    <?php if ($is_member): ?>
                        <div class="create-post">
                            <textarea placeholder="What's on your mind?" id="postContent"></textarea>
                            <div class="post-actions">
                                <button class="btn btn-secondary">
                                    <span class="material-symbols-rounded">attach_file</span>
                                    Attach
                                </button>
                                <button class="btn btn-primary" onclick="createPost()">Post</button>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if ($posts->num_rows > 0): ?>
                        <?php while ($post = $posts->fetch_assoc()): ?>
                            <div class="post-card">
                                <div class="post-header">
                                    <div class="post-avatar"
                                        style="background-image: url('<?php echo $post['profile_picture'] ? htmlspecialchars($post['profile_picture']) : 'https://ui-avatars.com/api/?name=' . urlencode($post['fullname']) . '&background=47b4eb&color=fff'; ?>');">
                                    </div>
                                    <div class="post-author-info">
                                        <h4><?php echo htmlspecialchars($post['fullname']); ?></h4>
                                        <div class="post-time">
                                            <?php echo date('M d, Y \a\t g:i A', strtotime($post['created_at'])); ?></div>
                                    </div>
                                </div>
                                <div class="post-content">
                                    <?php echo nl2br(htmlspecialchars($post['content'])); ?>
                                </div>
                                <div class="post-footer">
                                    <div class="post-action">
                                        <span class="material-symbols-rounded">thumb_up</span>
                                        <span><?php echo $post['likes']; ?></span>
                                    </div>
                                    <div class="post-action">
                                        <span class="material-symbols-rounded">comment</span>
                                        <span><?php echo $post['comment_count']; ?> Comments</span>
                                    </div>
                                    <div class="post-action">
                                        <span class="material-symbols-rounded">share</span>
                                        <span>Share</span>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <span class="material-symbols-rounded">forum</span>
                            <h3>No posts yet</h3>
                            <p><?php echo $is_member ? 'Be the first to post in this group!' : 'Join the group to see posts'; ?>
                            </p>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Sidebar -->
                <aside>
                    <div class="sidebar-card">
                        <h3>Members (<?php echo $group['member_count']; ?>)</h3>
                        <?php while ($member = $members->fetch_assoc()): ?>
                            <div class="member-item">
                                <div class="member-avatar"
                                    style="background-image: url('<?php echo $member['profile_picture'] ? htmlspecialchars($member['profile_picture']) : 'https://ui-avatars.com/api/?name=' . urlencode($member['fullname']) . '&background=47b4eb&color=fff'; ?>');">
                                </div>
                                <div class="member-info">
                                    <div class="member-name"><?php echo htmlspecialchars($member['fullname']); ?></div>
                                    <div class="member-role"><?php echo ucfirst($member['role']); ?></div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                </aside>
            </div>
        </div>
    </div>

    <script>
        function joinGroup(groupId) {
            fetch('join-group.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'group_id=' + groupId
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Joined Successfully!',
                            text: data.message,
                            confirmButtonColor: '#47b4eb',
                            background: '#1a2a32',
                            color: '#f6f7f8'
                        }).then(() => location.reload());
                    }
                });
        }

        function leaveGroup(groupId) {
            Swal.fire({
                title: 'Leave Group?',
                text: 'Are you sure you want to leave this group?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#e74c3c',
                cancelButtonColor: '#243b47',
                confirmButtonText: 'Yes, leave',
                background: '#1a2a32',
                color: '#f6f7f8'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Add leave group logic here
                    location.href = 'groups.php';
                }
            });
        }

        function createPost() {
            const content = document.getElementById('postContent').value.trim();
            if (!content) {
                Swal.fire({
                    icon: 'error',
                    title: 'Empty Post',
                    text: 'Please write something before posting',
                    confirmButtonColor: '#47b4eb',
                    background: '#1a2a32',
                    color: '#f6f7f8'
                });
                return;
            }

            fetch('create-post.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'group_id=<?php echo $group_id; ?>&content=' + encodeURIComponent(content)
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    }
                });
        }

        <?php if (isset($_SESSION['success_message'])): ?>
            Swal.fire({
                icon: 'success',
                title: 'Success!',
                text: '<?php echo $_SESSION['success_message']; ?>',
                confirmButtonColor: '#47b4eb',
                background: '#1a2a32',
                color: '#f6f7f8'
            });
            <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>
    </script>
</body>

</html>