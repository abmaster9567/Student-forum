<?php
require_once '../conn/config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Get user's joined groups
$stmt = $conn->prepare("
    SELECT g.*, 
           (SELECT COUNT(*) FROM group_members WHERE group_id = g.id) as member_count,
           (SELECT MAX(created_at) FROM posts WHERE group_id = g.id) as last_post_time
    FROM groups g
    INNER JOIN group_members gm ON g.id = gm.group_id
    WHERE gm.user_id = ?
    ORDER BY last_post_time DESC
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$joined_groups = $stmt->get_result();
$stmt->close();

// Get suggested groups (groups user hasn't joined)
$stmt = $conn->prepare("
    SELECT g.*, 
           (SELECT COUNT(*) FROM group_members WHERE group_id = g.id) as member_count
    FROM groups g
    WHERE g.id NOT IN (SELECT group_id FROM group_members WHERE user_id = ?)
    ORDER BY member_count DESC
    LIMIT 6
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$suggested_groups = $stmt->get_result();
$stmt->close();
include 'header.php'; 
include 'sidebar.php'; 

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Groups - Student Forum</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded" />
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;700;800&display=swap" rel="stylesheet"/>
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

        .groups-wrapper {
            margin-left: 265px;
            padding: 40px;
        }

        .groups-container {
            max-width: 1400px;
            margin: 0 auto;
        }

        /* Header Section */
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

        /* Actions Bar */
        .actions-bar {
            display: flex;
            gap: 16px;
            align-items: center;
            margin-bottom: 32px;
            flex-wrap: wrap;
        }

        .search-wrapper {
            position: relative;
            flex: 1;
            min-width: 300px;
        }

        .search-wrapper .material-symbols-rounded {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #93b6c8;
            font-size: 20px;
        }

        .search-wrapper input {
            width: 100%;
            padding: 12px 16px 12px 44px;
            border-radius: 8px;
            border: 1px solid var(--border-color);
            background: var(--card-bg);
            color: var(--bg-light);
            font-family: "Plus Jakarta Sans", sans-serif;
            font-size: 14px;
        }

        .search-wrapper input:focus {
            outline: none;
            border-color: var(--primary-color);
        }

        .sort-wrapper {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .sort-wrapper label {
            font-size: 14px;
            font-weight: 500;
            color: #93b6c8;
        }

        .sort-wrapper select {
            padding: 12px 16px;
            border-radius: 8px;
            border: 1px solid var(--border-color);
            background: var(--card-bg);
            color: var(--bg-light);
            font-family: "Plus Jakarta Sans", sans-serif;
            font-size: 14px;
            cursor: pointer;
        }

        .sort-wrapper select:focus {
            outline: none;
            border-color: var(--primary-color);
        }

        .create-group-btn {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 12px 20px;
            background: var(--primary-color);
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            transition: background 0.2s;
        }

        .create-group-btn:hover {
            background: #3a9ed4;
        }

        /* Section Title */
        .section-title {
            font-size: 22px;
            font-weight: 700;
            margin-bottom: 20px;
            color: var(--bg-light);
        }

        /* Groups Grid */
        .groups-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 24px;
            margin-bottom: 48px;
        }

        .group-card {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 20px;
            transition: all 0.2s;
            cursor: pointer;
        }

        .group-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.3);
        }

        .group-header {
            display: flex;
            gap: 16px;
            margin-bottom: 16px;
        }

        .group-image {
            width: 64px;
            height: 64px;
            border-radius: 8px;
            background-size: cover;
            background-position: center;
            flex-shrink: 0;
        }

        .group-info {
            flex: 1;
        }

        .group-info h3 {
            font-size: 18px;
            font-weight: 700;
            margin-bottom: 4px;
            color: var(--bg-light);
        }

        .group-info p {
            font-size: 14px;
            color: #93b6c8;
            line-height: 1.4;
        }

        .group-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 14px;
            color: #93b6c8;
            margin-bottom: 16px;
        }

        .group-meta-item {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .group-meta-item .material-symbols-rounded {
            font-size: 18px;
        }

        .group-actions {
            display: flex;
            gap: 8px;
        }

        .btn-enter {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 10px 16px;
            background: rgba(71, 180, 235, 0.1);
            color: var(--primary-color);
            border: none;
            border-radius: 8px;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            transition: background 0.2s;
        }

        .btn-enter:hover {
            background: rgba(71, 180, 235, 0.2);
        }

        .btn-join {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 10px 16px;
            background: var(--primary-color);
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            transition: background 0.2s;
        }

        .btn-join:hover {
            background: #3a9ed4;
        }

        .btn-more {
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #243b47;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: background 0.2s;
        }

        .btn-more:hover {
            background: #2d4f5f;
        }

        .btn-ignore {
            padding: 10px 16px;
            background: #243b47;
            color: #93b6c8;
            border: none;
            border-radius: 8px;
            font-weight: 500;
            font-size: 14px;
            cursor: pointer;
            transition: background 0.2s;
        }

        .btn-ignore:hover {
            background: #2d4f5f;
        }

        .trending-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 4px 8px;
            background: rgba(16, 185, 129, 0.1);
            color: #10b981;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 600;
        }

        .trending-badge .material-symbols-rounded {
            font-size: 16px;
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

        .empty-state h3 {
            font-size: 20px;
            margin-bottom: 8px;
            color: var(--bg-light);
        }

        /* Responsive */
        @media (max-width: 1024px) {
            .groups-grid {
                grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            }
        }

        @media (max-width: 768px) {
            .groups-wrapper {
                margin-left: 0;
                padding: 20px;
                
            }
            .groups-container {
                margin-top: 50px;
            }

            .groups-grid {
                grid-template-columns: 1fr;
            }

            .actions-bar {
                flex-direction: column;
                align-items: stretch;
            }

            .search-wrapper {
                min-width: 100%;
            }

            .page-header h1 {
                font-size: 28px;
            }
        }
    </style>
</head>
<body>
    
    <div class="groups-wrapper">
        <div class="groups-container">
            <!-- Page Header -->
            <div class="page-header">
                <h1>My Groups</h1>
                <p>Browse and manage all the groups you're a part of.</p>
            </div>

            <!-- Actions Bar -->
            <div class="actions-bar">
                <div class="search-wrapper">
                    <span class="material-symbols-rounded">search</span>
                    <input type="text" placeholder="Search groups..." id="searchInput">
                </div>
                <div class="sort-wrapper">
                    <label>Sort by:</label>
                    <select id="sortSelect">
                        <option value="popularity">Popularity</option>
                        <option value="name">Name</option>
                        <option value="recent">Recent Activity</option>
                    </select>
                </div>
                <button class="create-group-btn" onclick="location.href='create-group.php'">
                    <span class="material-symbols-rounded">add</span>
                    Create Group
                </button>
            </div>

            <!-- Joined Groups Section -->
            <section>
                <h2 class="section-title">Joined Groups</h2>
                <?php if ($joined_groups->num_rows > 0): ?>
                    <div class="groups-grid">
                        <?php while ($group = $joined_groups->fetch_assoc()): ?>
                            <div class="group-card">
                                <div class="group-header">
                                    <div class="group-image" style="background-image: url('<?php echo $group['cover_image'] ? '../' . htmlspecialchars($group['cover_image']) : 'https://via.placeholder.com/64'; ?>');"></div>
                                    <div class="group-info">
                                        <h3><?php echo htmlspecialchars($group['name']); ?></h3>
                                        <p><?php echo htmlspecialchars(substr($group['description'], 0, 80)) . '...'; ?></p>
                                    </div>
                                </div>
                                <div class="group-meta">
                                    <div class="group-meta-item">
                                        <span class="material-symbols-rounded">groups</span>
                                        <span><?php echo $group['member_count']; ?> Members</span>
                                    </div>
                                    <div class="group-meta-item">
                                        <span class="material-symbols-rounded">chat_bubble</span>
                                        <span>Last post: <?php echo $group['last_post_time'] ? date('M d', strtotime($group['last_post_time'])) : 'No posts'; ?></span>
                                    </div>
                                </div>
                                <div class="group-actions">
                                    <button class="btn-enter" onclick="location.href='group-detail.php?id=<?php echo $group['id']; ?>'">
                                        <span class="material-symbols-rounded">arrow_forward</span>
                                        Enter
                                    </button>
                                    <button class="btn-more">
                                        <span class="material-symbols-rounded">more_vert</span>
                                    </button>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <span class="material-symbols-rounded">groups</span>
                        <h3>No groups joined yet</h3>
                        <p>Join groups below to start collaborating with your peers!</p>
                    </div>
                <?php endif; ?>
            </section>

            <!-- Suggested Groups Section -->
            <section>
                <h2 class="section-title">Suggested Groups</h2>
                <?php if ($suggested_groups->num_rows > 0): ?>
                    <div class="groups-grid">
                        <?php while ($group = $suggested_groups->fetch_assoc()): ?>
                            <div class="group-card">
                                <div class="group-header">
                                    <div class="group-image" style="background-image: url('<?php echo $group['cover_image'] ? '../' . htmlspecialchars($group['cover_image']) : 'https://via.placeholder.com/64'; ?>');"></div>
                                    <div class="group-info">
                                        <h3><?php echo htmlspecialchars($group['name']); ?></h3>
                                        <p><?php echo htmlspecialchars(substr($group['description'], 0, 80)) . '...'; ?></p>
                                    </div>
                                </div>
                                <div class="group-meta">
                                    <div class="group-meta-item">
                                        <span class="material-symbols-rounded">groups</span>
                                        <span><?php echo $group['member_count']; ?> Members</span>
                                    </div>
                                    <?php if ($group['member_count'] > 100): ?>
                                        <div class="trending-badge">
                                            <span class="material-symbols-rounded">trending_up</span>
                                            Trending
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="group-actions">
                                    <button class="btn-join" onclick="joinGroup(<?php echo $group['id']; ?>)">
                                        <span class="material-symbols-rounded">add</span>
                                        Join
                                    </button>
                                    <button class="btn-ignore" onclick="ignoreGroup(<?php echo $group['id']; ?>)">
                                        Ignore
                                    </button>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <p>No more groups to suggest at the moment.</p>
                    </div>
                <?php endif; ?>
            </section>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        // Join group function
        function joinGroup(groupId) {
            fetch('join-group.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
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
                        color: '#f6f7f8',
                        confirmButtonText: 'Okay'
                    }).then(() => {
                        location.reload();
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Failed to Join',
                        text: data.message,
                        confirmButtonColor: '#47b4eb',
                        background: '#1a2a32',
                        color: '#f6f7f8',
                        confirmButtonText: 'Okay'
                    });
                }
            });
        }

        // Ignore group function
        function ignoreGroup(groupId) {
            // Just hide the card for now
            event.target.closest('.group-card').style.display = 'none';
        }

        // Search functionality
        document.getElementById('searchInput').addEventListener('input', function(e) {
            const searchTerm = e.target.value.toLowerCase();
            const groupCards = document.querySelectorAll('.group-card');
            
            groupCards.forEach(card => {
                const groupName = card.querySelector('h3').textContent.toLowerCase();
                const groupDesc = card.querySelector('p').textContent.toLowerCase();
                
                if (groupName.includes(searchTerm) || groupDesc.includes(searchTerm)) {
                    card.style.display = 'block';
                } else {
                    card.style.display = 'none';
                }
            });
        });
    </script>
</body>
</html>